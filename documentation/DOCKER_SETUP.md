# UP Cebu TTBDO — Local Docker Setup & Transfer Guide

This project is containerized with **Docker Compose** so anyone can run it locally without installing PHP, Composer, Node.js, or MySQL on their machine.

---

## What Docker Handles Automatically

When the `app` container starts (`docker/entrypoint.sh`), it automatically checks and sets up everything needed:

1. **Environment file:** Copies `.env.example` to `.env` if `.env` is missing.
2. **PHP dependencies:** Runs `composer install` if `vendor/` is missing.
3. **App key:** Runs `php artisan key:generate` if `APP_KEY` is empty.
4. **Database (SQLite default):** Creates `database/database.sqlite` if missing, runs `php artisan migrate --force`, and runs `php artisan db:seed --force` on a fresh database (when no `Admin` records exist yet).
5. **Frontend assets:** Runs `npm install` and `npm run build` (using Node.js 22 inside the container) if `node_modules/` or `public/build/manifest.json` is missing.
6. **Storage link & permissions:** Runs `php artisan storage:link` if `public/storage` is missing and ensures `storage/` and `bootstrap/cache/` are writable.

---

## Prerequisites on the Receiving Device

* **Docker Desktop** (Windows/macOS) or **Docker Engine + Docker Compose** (Linux), running.
* Ports **`8080`** (Nginx web server) and **`3307`** (MySQL container) must be available.

---

## Running on Another Device

### 1. Transfer the project
Either:
* **Clone via Git:**
  ```bash
  git clone <your-repo-url> up_cebu
  cd up_cebu
  ```
* **Or copy the `up_cebu` folder** (USB / zip / local network) and open a terminal inside it.

### 2. Build and start the containers
```bash
docker compose up -d --build
```

> **Note:** On the very first run after a fresh `git clone`, Composer, npm, and Vite will install and build in the background for a minute or two before `php-fpm` starts. You can watch the progress with:
> ```bash
> docker compose logs -f app
> ```

### 3. Open the application
Visit **[http://localhost:8080](http://localhost:8080)** in your browser.

---

## Useful Commands

| Action | Command |
| :--- | :--- |
| Start containers | `docker compose up -d` |
| Rebuild after `Dockerfile` changes | `docker compose up -d --build` |
| Stop containers | `docker compose down` |
| View setup / app logs | `docker compose logs -f app` |
| Run Artisan commands | `docker compose exec app php artisan <command>` |
| Run Composer inside container | `docker compose exec app composer <command>` |
| Run npm inside container | `docker compose exec app npm <command>` |

---

## Switching to MySQL (Optional)

By default, `.env.example` uses **SQLite** (`database/database.sqlite`), which is the simplest option for local sharing. If you prefer to use the `db` (MySQL 8.0) container defined in `docker-compose.yml`, update `.env` to:

```env
DB_CONNECTION=mysql
DB_HOST=db
DB_PORT=3306
DB_DATABASE=up_cebu
DB_USERNAME=up_cebu_user
DB_PASSWORD=secret_password
```

Then restart the `app` container so the entrypoint runs migrations against MySQL:

```bash
docker compose restart app
```

---

## Troubleshooting

* **Port `8080` or `3307` already in use:** Update the host port in `docker-compose.yml` (for example, `"8081:80"` instead of `"8080:80"`), then run `docker compose up -d`.
* **Broken `public/storage` symlink after copying on Windows:** Delete `public/storage` and run:
  ```bash
  docker compose exec app php artisan storage:link
  ```
* **Re-run frontend build after editing CSS/JS:**
  ```bash
  docker compose exec app npm run build
  ```
