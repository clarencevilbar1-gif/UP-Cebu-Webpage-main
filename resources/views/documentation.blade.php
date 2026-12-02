<!DOCTYPE html>
<html lang="en" class="scroll-smooth">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Documentation — UP Cebu TTBDO</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600&family=Source+Sans+3:wght@400;500;600;700;800&family=Source+Serif+4:wght@600;700&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/@tailwindcss/browser@4"></script>
    <style>
        body {
            font-family: 'Source Sans 3', system-ui, -apple-system, sans-serif;
        }
        h1, h2, .font-serif-title {
            font-family: 'Source Serif 4', Georgia, serif;
        }
        pre, code {
            font-family: 'JetBrains Mono', ui-monospace, SFMono-Regular, Menlo, monospace;
        }
    </style>
</head>

<body class="bg-stone-50 text-stone-800 antialiased">

    <!-- Top Navigation Bar -->
    <header class="sticky top-0 z-40 border-b border-stone-200 bg-white/90 backdrop-blur">
        <div class="mx-auto flex max-w-7xl items-center justify-between px-4 py-3.5 sm:px-6 lg:px-8">
            <div class="flex items-center gap-3">
                <span class="inline-flex h-9 w-9 items-center justify-center rounded-lg bg-[#7B1113] text-sm font-bold text-white shadow-sm">
                    UP
                </span>
                <div>
                    <div class="text-sm font-bold tracking-tight text-stone-900">UP Cebu TTBDO</div>
                    <div class="text-xs text-stone-500">System &amp; Environment Documentation</div>
                </div>
            </div>

            <div class="flex items-center gap-2 sm:gap-3">
                <a href="{{ route('home') }}"
                   class="rounded-lg border border-stone-200 bg-white px-3 py-1.5 text-xs font-semibold text-stone-700 transition hover:border-stone-300 hover:bg-stone-100 sm:text-sm">
                    &larr; Portal
                </a>
                <a href="{{ route('admin.dashboard') }}"
                   class="rounded-lg bg-[#7B1113] px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-[#5e0d0f] sm:text-sm">
                    Admin Panel
                </a>
            </div>
        </div>
    </header>

    <!-- Hero Banner -->
    <section class="border-b border-stone-200 bg-gradient-to-br from-[#7B1113] via-[#5e0d0f] to-[#3a0708] text-white">
        <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8 lg:py-12">
            <div class="flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
                <div class="max-w-2xl">
                    <span class="inline-flex items-center gap-1.5 rounded-full border border-[#C59B27]/50 bg-[#C59B27]/15 px-3 py-1 text-xs font-semibold uppercase tracking-wider text-[#F5D67B]">
                        Local Dev &amp; Setup Reference
                    </span>
                    <h1 class="mt-3 text-3xl font-bold tracking-tight sm:text-4xl">
                        Docker &amp; Laravel Configuration
                    </h1>
                    <p class="mt-2 text-sm leading-relaxed text-stone-200 sm:text-base">
                        Everything needed to run, transfer, and maintain the UP Cebu TTBDO portal locally—powered by automated container provisioning.
                    </p>
                </div>

                <!-- Live Non-Sensitive Runtime Badges -->
                <div class="flex flex-wrap gap-2">
                    <span class="rounded-lg border border-white/15 bg-white/10 px-3 py-1.5 text-xs font-medium backdrop-blur">
                        PHP <strong class="text-[#F5D67B]">{{ PHP_VERSION }}</strong>
                    </span>
                    <span class="rounded-lg border border-white/15 bg-white/10 px-3 py-1.5 text-xs font-medium backdrop-blur">
                        Laravel <strong class="text-[#F5D67B]">{{ app()->version() }}</strong>
                    </span>
                    <span class="rounded-lg border border-white/15 bg-white/10 px-3 py-1.5 text-xs font-medium backdrop-blur">
                        Env <strong class="text-[#F5D67B]">{{ config('app.env') }}</strong>
                    </span>
                    <span class="rounded-lg border border-white/15 bg-white/10 px-3 py-1.5 text-xs font-medium backdrop-blur">
                        DB <strong class="text-[#F5D67B]">{{ config('database.default') }}</strong>
                    </span>
                </div>
            </div>
        </div>
    </section>

    <!-- Main Layout -->
    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 gap-8 lg:grid-cols-12">

            <!-- Sidebar Navigation -->
            <aside class="lg:col-span-3">
                <nav class="sticky top-20 space-y-6 rounded-2xl border border-stone-200 bg-white p-4 shadow-sm">
                    <div>
                        <p class="px-2 text-xs font-bold uppercase tracking-wider text-stone-400">Sections</p>
                        <ul class="mt-2 space-y-1 text-sm">
                            <li>
                                <a href="#docker-configuration"
                                   class="flex items-center justify-between rounded-lg px-3 py-2 font-semibold text-[#7B1113] bg-[#7B1113]/5 hover:bg-[#7B1113]/10">
                                    <span>Docker Configuration</span>
                                    <span class="text-xs">&rarr;</span>
                                </a>
                            </li>
                            <li>
                                <a href="#docker-services" class="block rounded-lg px-3 py-1.5 pl-5 text-stone-600 hover:bg-stone-100 hover:text-stone-900">
                                    Containers &amp; Ports
                                </a>
                            </li>
                            <li>
                                <a href="#docker-entrypoint" class="block rounded-lg px-3 py-1.5 pl-5 text-stone-600 hover:bg-stone-100 hover:text-stone-900">
                                    Auto-Setup Entrypoint
                                </a>
                            </li>
                            <li>
                                <a href="#docker-transfer" class="block rounded-lg px-3 py-1.5 pl-5 text-stone-600 hover:bg-stone-100 hover:text-stone-900">
                                    Transfer &amp; Commands
                                </a>
                            </li>
                        </ul>
                    </div>

                    <div class="border-t border-stone-100 pt-4">
                        <ul class="space-y-1 text-sm">
                            <li>
                                <a href="#laravel-configuration"
                                   class="flex items-center justify-between rounded-lg px-3 py-2 font-semibold text-[#7B1113] bg-[#7B1113]/5 hover:bg-[#7B1113]/10">
                                    <span>Laravel Configuration</span>
                                    <span class="text-xs">&rarr;</span>
                                </a>
                            </li>
                            <li>
                                <a href="#laravel-database" class="block rounded-lg px-3 py-1.5 pl-5 text-stone-600 hover:bg-stone-100 hover:text-stone-900">
                                    Database (SQLite / MySQL)
                                </a>
                            </li>
                            <li>
                                <a href="#laravel-routes" class="block rounded-lg px-3 py-1.5 pl-5 text-stone-600 hover:bg-stone-100 hover:text-stone-900">
                                    Key Routes &amp; Assets
                                </a>
                            </li>
                            <li>
                                <a href="#laravel-troubleshooting" class="block rounded-lg px-3 py-1.5 pl-5 text-stone-600 hover:bg-stone-100 hover:text-stone-900">
                                    Troubleshooting
                                </a>
                            </li>
                        </ul>
                    </div>
                </nav>
            </aside>

            <!-- Content Column -->
            <main class="space-y-12 lg:col-span-9">

                <!-- ====================================================== -->
                <!-- SECTION 1: DOCKER CONFIGURATION                        -->
                <!-- ====================================================== -->
                <section id="docker-configuration" class="space-y-8">
                    <div class="border-b border-stone-200 pb-4">
                        <span class="text-xs font-bold uppercase tracking-wider text-[#C59B27]">Section 01</span>
                        <h2 class="mt-1 text-2xl font-bold text-stone-900 sm:text-3xl">Docker Configuration</h2>
                        <p class="mt-1 text-sm text-stone-600">
                            Defined in <code class="rounded bg-stone-200/70 px-1.5 py-0.5 text-xs">Dockerfile</code>,
                            <code class="rounded bg-stone-200/70 px-1.5 py-0.5 text-xs">docker-compose.yml</code>, and
                            <code class="rounded bg-stone-200/70 px-1.5 py-0.5 text-xs">docker/entrypoint.sh</code>.
                        </p>
                    </div>

                    <!-- Containers & Ports -->
                    <div id="docker-services" class="space-y-4">
                        <h3 class="text-lg font-bold text-stone-900">Containers &amp; Ports</h3>
                        <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                            <div class="rounded-xl border border-stone-200 bg-white p-5 shadow-sm">
                                <div class="flex items-center justify-between">
                                    <span class="rounded-md bg-emerald-50 px-2 py-0.5 text-xs font-bold text-emerald-700">app</span>
                                    <span class="text-xs text-stone-400">Port 9000 (internal)</span>
                                </div>
                                <h4 class="mt-3 font-bold text-stone-900">up_cebu_app</h4>
                                <p class="mt-1 text-xs leading-relaxed text-stone-600">
                                    PHP 8.2-FPM with <code class="text-stone-800">pdo_mysql</code>, <code class="text-stone-800">pdo_sqlite</code>, <code class="text-stone-800">gd</code>, <code class="text-stone-800">zip</code>, Composer, and Node.js 22 LTS.
                                </p>
                            </div>

                            <div class="rounded-xl border border-stone-200 bg-white p-5 shadow-sm">
                                <div class="flex items-center justify-between">
                                    <span class="rounded-md bg-blue-50 px-2 py-0.5 text-xs font-bold text-blue-700">web</span>
                                    <span class="text-xs font-semibold text-stone-600">localhost:8080</span>
                                </div>
                                <h4 class="mt-3 font-bold text-stone-900">up_cebu_web</h4>
                                <p class="mt-1 text-xs leading-relaxed text-stone-600">
                                    Nginx Alpine serving <code class="text-stone-800">/var/www/html/public</code> via <code class="text-stone-800">docker/nginx/conf.d/app.conf</code>.
                                </p>
                            </div>

                            <div class="rounded-xl border border-stone-200 bg-white p-5 shadow-sm">
                                <div class="flex items-center justify-between">
                                    <span class="rounded-md bg-amber-50 px-2 py-0.5 text-xs font-bold text-amber-700">db</span>
                                    <span class="text-xs font-semibold text-stone-600">localhost:3307</span>
                                </div>
                                <h4 class="mt-3 font-bold text-stone-900">up_cebu_db</h4>
                                <p class="mt-1 text-xs leading-relaxed text-stone-600">
                                    MySQL 8.0 mapped to host port <code class="text-stone-800">3307</code> (avoids XAMPP port 3306 conflict) with persistent volume <code class="text-stone-800">up_cebu_db_data</code>.
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Auto-Setup Entrypoint -->
                    <div id="docker-entrypoint" class="rounded-2xl border border-stone-200 bg-white p-6 shadow-sm">
                        <h3 class="text-lg font-bold text-stone-900">Automatic Container Entrypoint</h3>
                        <p class="mt-1 text-sm text-stone-600">
                            On container boot, <code class="rounded bg-stone-100 px-1.5 py-0.5 text-xs">docker/entrypoint.sh</code> automatically prepares any missing environment pieces before starting <code class="rounded bg-stone-100 px-1.5 py-0.5 text-xs">php-fpm</code>:
                        </p>
                        <ol class="mt-4 grid grid-cols-1 gap-3 text-sm sm:grid-cols-2">
                            <li class="flex gap-3 rounded-lg bg-stone-50 p-3">
                                <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-[#7B1113] text-xs font-bold text-white">1</span>
                                <div><strong class="text-stone-900">.env Setup:</strong> Copies <code>.env.example</code> to <code>.env</code> if missing.</div>
                            </li>
                            <li class="flex gap-3 rounded-lg bg-stone-50 p-3">
                                <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-[#7B1113] text-xs font-bold text-white">2</span>
                                <div><strong class="text-stone-900">Composer:</strong> Runs <code>composer install</code> if <code>vendor/</code> is missing.</div>
                            </li>
                            <li class="flex gap-3 rounded-lg bg-stone-50 p-3">
                                <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-[#7B1113] text-xs font-bold text-white">3</span>
                                <div><strong class="text-stone-900">App Key:</strong> Runs <code>php artisan key:generate --force</code> if empty.</div>
                            </li>
                            <li class="flex gap-3 rounded-lg bg-stone-50 p-3">
                                <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-[#7B1113] text-xs font-bold text-white">4</span>
                                <div><strong class="text-stone-900">Database &amp; Seed:</strong> Creates SQLite file (or waits for MySQL), runs <code>migrate --force</code>, and seeds if empty.</div>
                            </li>
                            <li class="flex gap-3 rounded-lg bg-stone-50 p-3">
                                <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-[#7B1113] text-xs font-bold text-white">5</span>
                                <div><strong class="text-stone-900">Vite Assets:</strong> Runs <code>npm install</code> &amp; <code>npm run build</code> if missing.</div>
                            </li>
                            <li class="flex gap-3 rounded-lg bg-stone-50 p-3">
                                <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-[#7B1113] text-xs font-bold text-white">6</span>
                                <div><strong class="text-stone-900">Storage &amp; Perms:</strong> Links <code>public/storage</code> and sets <code>storage/</code> permissions.</div>
                            </li>
                        </ol>
                    </div>

                    <!-- Transfer & Commands -->
                    <div id="docker-transfer" class="space-y-4">
                        <h3 class="text-lg font-bold text-stone-900">Running on Another Device &amp; Common Commands</h3>
                        <p class="text-sm text-stone-600">
                            Whether the other party clones via Git or copies the folder locally, they only need Docker Desktop running and:
                        </p>

                        <div class="overflow-hidden rounded-xl border border-stone-800 bg-stone-900 text-stone-100 shadow-sm">
                            <div class="flex items-center justify-between border-b border-stone-800 px-4 py-2 text-xs text-stone-400">
                                <span>Build &amp; Start (First Time / After Transfer)</span>
                                <button type="button" onclick="copyCode(this)" class="rounded bg-stone-800 px-2.5 py-1 text-xs font-medium text-stone-200 hover:bg-stone-700">Copy</button>
                            </div>
                            <pre class="overflow-x-auto p-4 text-xs leading-relaxed"><code>docker compose up -d --build
docker compose logs -f app</code></pre>
                        </div>

                        <div class="overflow-hidden rounded-xl border border-stone-800 bg-stone-900 text-stone-100 shadow-sm">
                            <div class="flex items-center justify-between border-b border-stone-800 px-4 py-2 text-xs text-stone-400">
                                <span>Everyday Container Commands</span>
                                <button type="button" onclick="copyCode(this)" class="rounded bg-stone-800 px-2.5 py-1 text-xs font-medium text-stone-200 hover:bg-stone-700">Copy</button>
                            </div>
                            <pre class="overflow-x-auto p-4 text-xs leading-relaxed"><code># Start / Stop containers
docker compose up -d
docker compose down

# Run Artisan, Composer, or npm inside the app container
docker compose exec app php artisan migrate
docker compose exec app composer install
docker compose exec app npm run build</code></pre>
                        </div>
                    </div>
                </section>

                <!-- ====================================================== -->
                <!-- SECTION 2: LARAVEL CONFIGURATION                       -->
                <!-- ====================================================== -->
                <section id="laravel-configuration" class="space-y-8 pt-4">
                    <div class="border-b border-stone-200 pb-4">
                        <span class="text-xs font-bold uppercase tracking-wider text-[#C59B27]">Section 02</span>
                        <h2 class="mt-1 text-2xl font-bold text-stone-900 sm:text-3xl">Laravel Configuration</h2>
                        <p class="mt-1 text-sm text-stone-600">
                            Application runtime, database options, routing structure, and asset pipeline.
                        </p>
                    </div>

                    <!-- Database Configuration -->
                    <div id="laravel-database" class="space-y-4">
                        <h3 class="text-lg font-bold text-stone-900">Database Configuration</h3>
                        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                            <div class="rounded-xl border border-emerald-200 bg-emerald-50/40 p-5">
                                <span class="rounded bg-emerald-100 px-2 py-0.5 text-xs font-bold text-emerald-800">Default</span>
                                <h4 class="mt-2 font-bold text-stone-900">SQLite (File-Based)</h4>
                                <p class="mt-1 text-xs leading-relaxed text-stone-600">
                                    Configured in <code class="text-stone-800">.env.example</code> via <code class="text-stone-800">DB_CONNECTION=sqlite</code>.
                                    Data is stored in <code class="text-stone-800">database/database.sqlite</code>, making local folder transfers effortless.
                                </p>
                            </div>

                            <div class="rounded-xl border border-stone-200 bg-white p-5">
                                <span class="rounded bg-stone-100 px-2 py-0.5 text-xs font-bold text-stone-700">Optional</span>
                                <h4 class="mt-2 font-bold text-stone-900">MySQL 8.0 Container</h4>
                                <p class="mt-1 text-xs leading-relaxed text-stone-600">
                                    Update <code class="text-stone-800">.env</code> to connect to the <code class="text-stone-800">db</code> service in <code class="text-stone-800">docker-compose.yml</code>, then run <code class="text-stone-800">docker compose restart app</code>.
                                </p>
                            </div>
                        </div>

                        <div class="overflow-hidden rounded-xl border border-stone-800 bg-stone-900 text-stone-100 shadow-sm">
                            <div class="flex items-center justify-between border-b border-stone-800 px-4 py-2 text-xs text-stone-400">
                                <span>Optional .env snippet for Docker MySQL</span>
                                <button type="button" onclick="copyCode(this)" class="rounded bg-stone-800 px-2.5 py-1 text-xs font-medium text-stone-200 hover:bg-stone-700">Copy</button>
                            </div>
                            <pre class="overflow-x-auto p-4 text-xs leading-relaxed"><code>DB_CONNECTION=mysql
DB_HOST=db
DB_PORT=3306
DB_DATABASE=up_cebu
DB_USERNAME=up_cebu_user
DB_PASSWORD=secret_password</code></pre>
                        </div>
                    </div>

                    <!-- Key Routes & Assets -->
                    <div id="laravel-routes" class="space-y-4">
                        <h3 class="text-lg font-bold text-stone-900">Key Routes &amp; Frontend Assets</h3>
                        <div class="overflow-hidden rounded-xl border border-stone-200 bg-white shadow-sm">
                            <table class="w-full text-left text-sm">
                                <thead class="border-b border-stone-200 bg-stone-50 text-xs uppercase text-stone-500">
                                    <tr>
                                        <th class="px-4 py-3">Route</th>
                                        <th class="px-4 py-3">Purpose</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-stone-100 text-xs sm:text-sm">
                                    <tr>
                                        <td class="px-4 py-3 font-mono font-semibold text-[#7B1113]">/</td>
                                        <td class="px-4 py-3 text-stone-600">Public UP Cebu TTBDO Portal</td>
                                    </tr>
                                    <tr>
                                        <td class="px-4 py-3 font-mono font-semibold text-[#7B1113]">/documentation</td>
                                        <td class="px-4 py-3 text-stone-600">Docker &amp; Laravel Configuration Guide (this page)</td>
                                    </tr>
                                    <tr>
                                        <td class="px-4 py-3 font-mono font-semibold text-[#7B1113]">/admin</td>
                                        <td class="px-4 py-3 text-stone-600">Protected Admin Dashboard (<code>auth:admin</code> guard)</td>
                                    </tr>
                                    <tr>
                                        <td class="px-4 py-3 font-mono font-semibold text-[#7B1113]">/news/{slug} &amp; /events/{slug}</td>
                                        <td class="px-4 py-3 text-stone-600">Public News Articles &amp; Event Detail Pages</td>
                                    </tr>
                                    <tr>
                                        <td class="px-4 py-3 font-mono font-semibold text-[#7B1113]">/api/search</td>
                                        <td class="px-4 py-3 text-stone-600">Portal Search Endpoint</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <div class="rounded-xl border border-stone-200 bg-white p-5 text-sm text-stone-600 shadow-sm">
                            <strong class="text-stone-900">Frontend Stack:</strong> Laravel 12 + Vite 7 + Tailwind CSS v4 (<code class="text-xs">package.json</code>).
                            Run <code class="rounded bg-stone-100 px-1.5 py-0.5 text-xs">docker compose exec app npm run build</code> after editing Vite-bundled assets, or <code class="rounded bg-stone-100 px-1.5 py-0.5 text-xs">php artisan optimize:clear</code> if config/routes feel cached.
                        </div>
                    </div>

                    <!-- Troubleshooting -->
                    <div id="laravel-troubleshooting" class="rounded-2xl border border-amber-200 bg-amber-50/50 p-6">
                        <h3 class="text-lg font-bold text-stone-900">Troubleshooting</h3>
                        <ul class="mt-3 space-y-2 text-sm text-stone-700">
                            <li><strong>Port 8080 or 3307 already in use:</strong> Change the host port in <code>docker-compose.yml</code> (e.g., <code>"8081:80"</code>) and run <code>docker compose up -d</code>.</li>
                            <li><strong>Broken uploaded images after copying on Windows:</strong> Delete <code>public/storage</code> and run <code>docker compose exec app php artisan storage:link</code>.</li>
                            <li><strong>Fresh database reset:</strong> Run <code>docker compose exec app php artisan migrate:fresh --seed</code>.</li>
                        </ul>
                    </div>
                </section>

            </main>
        </div>
    </div>

    <footer class="mt-12 border-t border-stone-200 bg-white py-6 text-center text-xs text-stone-500">
        UP Cebu TTBDO &bull; Local Docker &amp; Laravel Configuration Reference
    </footer>

    <script>
        function copyCode(btn) {
            const pre = btn.closest('div').nextElementSibling;
            if (!pre) return;
            navigator.clipboard.writeText(pre.innerText.trim()).then(() => {
                const original = btn.textContent;
                btn.textContent = 'Copied!';
                setTimeout(() => { btn.textContent = original; }, 1500);
            });
        }
    </script>
</body>

</html>
