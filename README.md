# Barangay Management System

Laravel 13, Livewire 4, Tailwind CSS, and MySQL/MariaDB application for barangay resident services.

## Security and access

- `Captain`: all modules, administrative access, and user/role authority.
- `Secretary`: resident, blotter, certificate, treasury, health, and audit workflows.
- `Treasurer`: dashboard and treasury/fee collection only.
- `BHW`: dashboard and encrypted health/nutrition records only.
- Birth dates, contact numbers, PWD/senior flags, SMS payloads, and medical fields are encrypted at rest with the application key.
- Spatie Activitylog records model changes and the authenticated actor.
- Released PDF certificates contain a public verification QR code.

Seeded local accounts use these emails: `captain@barangay.local`, `secretary@barangay.local`, `treasurer@barangay.local`, and `bhw@barangay.local`. The initial password comes from `BMS_DEFAULT_PASSWORD`; change it before real use.

## Local setup

```bash
composer install
npm install
php artisan key:generate
php artisan migrate --seed
npm run build
php artisan serve
```

Run queued SMS jobs in a separate terminal:

```bash
php artisan queue:work --queue=sms,default
```

Set `SEMAPHORE_API_KEY` and `SEMAPHORE_SENDER_NAME` in `.env` to enable delivery. Without a key, queued messages are safely marked `Skipped` rather than sent.

## Verification

```bash
php artisan test
npm run build
```

The automated suite covers RBAC boundaries, authentication, database encryption, PDF generation, and public certificate verification.
