# Prima Car Rental — Phase 1 Setup Guide

All Phase 1 (Foundation) source files, migrations, Filament 3 resources, RTL-aware Blade views, seeders, and Pest tests are in place.

## 1. Install Local Prerequisites
- **Laravel Herd for Windows** (PHP 8.3 + Composer): https://herd.laravel.com/windows
- **MySQL 8** (e.g. via DBngin or MySQL Installer), with a database named `prima_car_rental`.

## 2. Install Dependencies & Run Migrations
Run these commands in the project root:

```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate

# Publish Spatie Permission & Activitylog migrations
php artisan vendor:publish --provider="Spatie\Permission\PermissionServiceProvider"
php artisan vendor:publish --provider="Spatie\Activitylog\ActivitylogServiceProvider" --tag="activitylog-migrations"

# Run migrations and Phase 1 seeders
php artisan migrate --seed
php artisan storage:link

# Build frontend assets
npm install
npm run build
```

## 3. Run Pest Tests
```powershell
php artisan test
```

## 4. Default Seeded Accounts (Password: `password`)
| Role | Email |
|---|---|
| Super Admin | `admin@primacars.bh` |
| Admin / Manager | `manager@primacars.bh` |
| Support Staff | `support@primacars.bh` |
| Customer | `customer@primacars.bh` |

Admin panel URL: `http://localhost:8000/admin` (after `php artisan serve`).
