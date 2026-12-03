#!/bin/sh
set -e

cd /var/www/html

# 1. Create .env from .env.example if missing
if [ ! -f .env ] && [ -f .env.example ]; then
    echo "[entrypoint] Creating .env from .env.example..."
    cp .env.example .env
fi

# 2. Install PHP dependencies if vendor/ is missing
if [ ! -f vendor/autoload.php ]; then
    echo "[entrypoint] Installing Composer dependencies..."
    composer install --no-interaction --prefer-dist
fi

# 3. Generate APP_KEY if empty
if [ -f .env ] && grep -qE '^APP_KEY=$' .env; then
    echo "[entrypoint] Generating Laravel APP_KEY..."
    php artisan key:generate --force
fi

# 4. Prepare database (SQLite by default, or wait for MySQL if configured)
DB_CONN=$(grep -E '^DB_CONNECTION=' .env | cut -d '=' -f2 | tr -d '\r' || echo "sqlite")
if [ "$DB_CONN" = "sqlite" ] || [ -z "$DB_CONN" ]; then
    if [ ! -f database/database.sqlite ]; then
        echo "[entrypoint] Creating database/database.sqlite..."
        touch database/database.sqlite
    fi
elif [ "$DB_CONN" = "mysql" ]; then
    echo "[entrypoint] Waiting for MySQL to be ready..."
    for i in $(seq 1 30); do
        if php -r "new PDO('mysql:host=' . (getenv('DB_HOST') ?: 'db') . ';port=' . (getenv('DB_PORT') ?: '3306'), getenv('DB_USERNAME') ?: 'up_cebu_user', getenv('DB_PASSWORD') ?: 'secret_password');" 2>/dev/null; then
            break
        fi
        sleep 2
    done
fi

# 5. Run migrations and seed only if no admins exist yet
echo "[entrypoint] Running database migrations..."
php artisan migrate --force

ADMIN_COUNT=$(php -r "
require 'vendor/autoload.php';
\$app = require 'bootstrap/app.php';
\$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
try {
    echo \App\Models\Admin::count();
} catch (Throwable \$e) {
    echo '0';
}
" 2>/dev/null || echo "0")

if [ "$ADMIN_COUNT" = "0" ]; then
    echo "[entrypoint] Seeding initial database records..."
    php artisan db:seed --force
fi

# 6. Install Node dependencies & build Vite assets if missing
if [ -f package.json ]; then
    if [ ! -d node_modules ]; then
        echo "[entrypoint] Installing npm dependencies..."
        npm install
    fi
    if [ ! -f public/build/manifest.json ]; then
        echo "[entrypoint] Building frontend assets..."
        npm run build
    fi
fi

# 7. Create storage symlink and ensure writable directories
if [ ! -e public/storage ]; then
    echo "[entrypoint] Linking storage..."
    php artisan storage:link || true
fi

# Make sure the writable directories exist and belong to the PHP-FPM user (www-data).
# This script runs as root, so without the chown, Laravel cannot write compiled
# views, cache or logs and throws "tempnam(): file created in the system's temporary directory".
mkdir -p storage/framework/views storage/framework/cache/data storage/framework/sessions storage/logs bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache 2>/dev/null || true
chmod -R 775 storage bootstrap/cache 2>/dev/null || true

# Windows bind mounts can ignore chown. If www-data still cannot write, open the
# permissions up (local development only).
if ! su -s /bin/sh www-data -c 'test -w storage/framework/views' 2>/dev/null; then
    echo "[entrypoint] chown did not stick; falling back to chmod 777 on storage..."
    chmod -R 777 storage bootstrap/cache 2>/dev/null || true
fi

exec "$@"
