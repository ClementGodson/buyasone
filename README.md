# BuyAsOne

A Laravel and Livewire foundation for Nigerian group buying. The current application provides public offer browsing, buyer/vendor accounts and vendor campaign publishing and local simulated checkout for quantity-limited deal rounds. Real payments, escrow, fulfilment, payouts and deployment remain future milestones.

## Local setup

Start MySQL in Laragon. From this directory in PowerShell, put Laragon Node and Git first:

```powershell
$env:Path = 'C:\laragon\bin\nodejs\node-v22;C:\laragon\bin\git\bin;' + $env:Path
composer install
Copy-Item .env.example .env # only if .env does not already exist
php artisan key:generate # only for a new installation
php artisan migrate
npm.cmd install
npm.cmd run build
php artisan serve --host=127.0.0.1 --port=8000
```

Create the `buyasone` MySQL database and configure credentials in `.env` first. Visit http://127.0.0.1:8000; `npm.cmd run dev` starts Vite for development. Never regenerate an existing application key or commit `.env`. Run `php artisan test --compact` for tests.

- [Local setup and verification](docs/local-setup.md)
- [Architecture and database](docs/architecture.md)
- [Authentication and permissions](docs/authentication.md)
- [Design reference and page inventory](docs/design-reference.md)
- [Deployment](docs/deployment.md)
- [Roadmap](docs/roadmap.md)
- [Changelog](docs/changelog.md)

Update code and documentation together when behavior changes.
