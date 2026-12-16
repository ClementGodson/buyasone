# Local setup and verification

Verified 2026-12-03 on Windows with Laragon: PHP 8.3.30, Composer 2.11.3, Node 22.22.0, npm 10.9.4, Git 2.47.1.windows.1, MySQL 8.4.3, Laravel 13.45.0 and Livewire 4.4.11. The default PATH instead resolved Node 22.14.0 and Git 2.48.1; PowerShell resolved npm.ps1 but blocked it by execution policy. Use the Laragon PATH in the README and `npm.cmd`. The reported npm 11.11.0 was not found in the Laragon Node directory.

MySQL was reachable at 127.0.0.1:3306 with the local root account. The `buyasone` database was created with utf8mb4 and the three default migrations ran in batch 1. Configure credentials only in `.env`; do not commit it. `npm.cmd run build` succeeded, with a non-blocking optional fontaine optimization notice. Git ignores `.env`, `vendor/`, `node_modules/`, and `public/build/`. No remote was configured.

The Laravel development server URL is http://127.0.0.1:8000 when started with the README command. Check the service with `php artisan migrate:status`, `npm.cmd run build`, and a browser request to that URL. On this machine Git may report dubious ownership because the repository was initialized by the sandbox account; a one-command workaround is `git -c safe.directory=C:/laragon/www/buyasone status`. Resolve ownership with your administrator if needed rather than broadly disabling the safety check.

HTTP verification: the Laravel development server returned HTTP 200 at http://127.0.0.1:8000 on 2026-12-03.

Milestone 2A adds the account migration and optional Google configuration described in [authentication](authentication.md). The local MySQL account migration ran in batch 2. Browser checks used a separate ignored SQLite database under `storage/app`; it is test-only and is not required for setup.


Milestone 3A: run `php artisan migrate --no-interaction` for the offers table. Local sample offers are optional: `php artisan db:seed --class=DemoOffersSeeder --no-interaction`. Uploaded listing images are stored privately on Laravel's local disk and served through the application. Back up storage along with the database. The user-reported private GitHub remote is now configured; the earlier statement that no remote existed described the original setup only.
