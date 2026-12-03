# BuyAsOne

Local Laravel foundation for a Nigerian group-buying application. Milestone 1A adds a Base44-inspired homepage with sample offers. Purchasing, escrow and settlement are not yet implemented.

## Setup on Windows with Laragon

Start MySQL in Laragon. In PowerShell from this directory, put Laragon's Node and Git first for this session:

```powershell
$env:Path = 'C:\laragon\bin\nodejs\node-v22;C:\laragon\bin\git\bin;' + $env:Path
composer install
Copy-Item .env.example .env # only if .env does not already exist
php artisan key:generate
```

Create an empty `buyasone` MySQL database, set the local database credentials in `.env`, then run:

```powershell
php artisan migrate
npm.cmd install
npm.cmd run build
php artisan serve --host=127.0.0.1 --port=8000
```

Visit http://127.0.0.1:8000. For frontend development, run `npm.cmd run dev` in another terminal. Do not regenerate the application key on an existing installation. Keep `.env` private. See [local setup](docs/local-setup.md), [roadmap](docs/roadmap.md), and [design reference](docs/design-reference.md). Update these documents alongside future changes.
