<?php

namespace App\Console\Commands;

use App\Services\DatabaseBackupService;
use Illuminate\Console\Command;
use Throwable;

class BackupDatabase extends Command
{
    protected $signature = 'bms:backup-database';
    protected $description = 'Create, encrypt, verify, and retain a database backup';

    public function handle(DatabaseBackupService $backups): int
    {
        try {
            $backup = $backups->create();
            activity('backup')->withProperties(['disk' => $backup['disk'], 'path' => $backup['path'], 'size' => $backup['size'], 'sha256' => $backup['sha256'], 'driver' => $backup['driver'], 'encrypted' => true])->log('Encrypted database backup created');
            $this->info("Encrypted backup created: {$backup['disk']}:{$backup['path']}");
            return self::SUCCESS;
        } catch (Throwable $exception) {
            report($exception);
            $this->error('Database backup failed. Review the application log for details.');
            return self::FAILURE;
        }
    }
}
