# Prima Car Rental — Production Deployment & Handover Guide

## 1. Environment Configuration (`.env`)
- Set `APP_ENV=production`, `APP_DEBUG=false`, `APP_TIMEZONE=Asia/Bahrain`, `APP_URL=https://primacars.bh`
- Configure MySQL 8 credentials (`DB_CONNECTION=mysql`, `DB_HOST`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`)
- Configure Queue & Cache (`QUEUE_CONNECTION=database`, `CACHE_STORE=database`, `SESSION_DRIVER=database`)
- Configure Mail (SMTP / Postmark / SES) and SMS (`SMS_DRIVER=twilio` or `unifonic` + credentials)
- Configure Payment Gateways in `.env`:
  - `PAYMENT_MOCK_ENABLED=false` (disable sandbox in production)
  - `PAYMENT_ON_ARRIVAL_ENABLED=true`
  - `BENEFIT_GATEWAY_ENABLED=true` + merchant/terminal/resource keys
  - `BENEFIT_PAY_ENABLED=true` + merchant/secret keys
  - `CREDIMAX_ENABLED=true` + merchant ID / API password
- Configure Google Socialite (`GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GOOGLE_REDIRECT_URI`)

## 2. Build & Optimize
```bash
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan storage:link
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan filament:optimize
```

## 3. Background Workers & Scheduler
- **Queue worker** (Supervisor / systemd):
  `php artisan queue:work --tries=3 --sleep=3`
- **Scheduler cron** (runs `bookings:expire-pending` every 5 minutes):
  `* * * * * cd /path/to/app && php artisan schedule:run >> /dev/null 2>&1`

## 4. Security, SSL & Backups
- Enforce HTTPS / SSL (Let's Encrypt or Cloudflare) and HSTS.
- Customer driving licences and passports are stored on the private `local` disk (`storage/app/private/customer-documents`) and served only through authenticated owner/staff routes.
- Schedule daily automated MySQL dumps (`mysqldump`) + `storage/app/private` backups to off-site encrypted storage.
