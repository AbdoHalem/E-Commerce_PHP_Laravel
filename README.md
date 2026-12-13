# Halem Store

Laravel 13 storefront and administration panel ported from [the MVC project](https://github.com/AbdoHalem/E-Commerce_MVC_ASP_DOTNET_Core). See [the parity specification](docs/PARITY.md) for workflows and intentional differences.

## Local setup

Use PHP 8.5 with PDO SQLite, BCMath, Fileinfo, GD, Mbstring and the standard Laravel extensions, Composer 2 and Node 22.12+ or 26 with npm. Run from the repository root.

```sh
composer install
php -r "file_exists('.env') || copy('.env.example', '.env');"
php artisan key:generate
php -r "file_exists('database/database.sqlite') || touch('database/database.sqlite');"
php artisan migrate --seed
php artisan storage:link
npm ci
npm run build
php artisan serve
```

Open http://127.0.0.1:8000/ for the catalog. Register a customer there. To provision an administrator set STORE_ADMIN_EMAIL, STORE_ADMIN_NAME and a strong STORE_ADMIN_PASSWORD in the ignored .env and run `php artisan db:seed`. Sign in and visit /admin. The seeder skips admin creation when credentials are blank and refuses to promote an existing customer. Remove the provisioning password from the environment after setup and clear STORE_ADMIN_EMAIL too before reseeding. Keep credentials out of Git. The six sample photos come from the public Halem Store demo and the logo from the MVC project.

Use npm run dev for Vite asset watching. Storefront CSS and JavaScript are served directly from public. Set IMAGE_DRIVER=local for development. In production set IMAGE_DRIVER=cloudinary and CLOUDINARY_URL to the Cloudinary SDK URL supplied by your account. Set APP_ENV=production, APP_DEBUG=false, APP_URL to the HTTPS origin and SESSION_SECURE_COOKIE=true. Serve only public/. Use a shared transactional database such as MySQL with InnoDB and shared cache/session storage across instances. Configure the web server and PHP to allow 5 MiB images with multipart overhead.

If the local PHP upload limit is below 5 MiB, set `PHP_INI_SCAN_DIR` in `.env` to the absolute path of this project's `development/php` directory and restart `php artisan serve`. This development configuration uses the system temporary directory for uploads and logs PHP errors instead of displaying them in HTTP responses. Configure production PHP separately.

## Verification

```sh
php artisan test
./vendor/bin/pint --test
npm run build
```

Pest uses in-memory SQLite and array sessions/cache. The [CI workflow](.github/workflows/laravel.yml) also runs `php tests/Concurrency/mysql.php` against a disposable MySQL database named `halem_contention` with APP_ENV=testing and array sessions/cache. It launches two PHP processes for the last unit, verifies one order and zero stock, then races two cancellations and verifies one restoration. The check creates records. Never point it at production.
