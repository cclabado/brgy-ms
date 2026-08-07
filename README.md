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

## Encrypted database backups

Backups are disabled until a dedicated encryption key is configured. Generate one once and store it both in the production environment and in a separate secure password manager:

```bash
php artisan bms:backup-key
```

Set `BMS_BACKUP_ENABLED=true` and copy the generated value into `BMS_BACKUP_ENCRYPTION_KEY`. Set `BMS_MYSQLDUMP_PATH` when `mysqldump` is not on the server PATH. The scheduler creates an encrypted, authenticated backup daily at 2:00 AM and removes files older than `BMS_BACKUP_RETENTION_DAYS`.

```bash
php artisan bms:backup-database
php artisan bms:backup-verify
php artisan bms:backup-decrypt backups/database/<file>.sql.gz.enc /secure/path/restore.sql.gz
```

Run Laravel's scheduler continuously in production (`php artisan schedule:work`) or invoke `php artisan schedule:run` every minute from cron. Decrypted dumps contain sensitive data; restore them promptly and securely remove them afterward. Test restoration regularly on an isolated database.
