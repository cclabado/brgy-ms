<?php

return [
    'enabled' => (bool) env('BMS_BACKUP_ENABLED', false),
    'disk' => env('BMS_BACKUP_DISK', 'local'),
    'path' => trim(env('BMS_BACKUP_PATH', 'backups/database'), '/'),
    'retention_days' => (int) env('BMS_BACKUP_RETENTION_DAYS', 30),
    'encryption_key' => env('BMS_BACKUP_ENCRYPTION_KEY'),
    'mysqldump_path' => env('BMS_MYSQLDUMP_PATH', 'mysqldump'),
];
