<?php

namespace App\Console\Commands;

use App\Services\DatabaseBackupService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Throwable;

class VerifyDatabaseBackup extends Command
{
    protected $signature = 'bms:backup-verify {path? : Backup path on the configured disk}';
    protected $description = 'Authenticate and verify an encrypted database backup';

    public function handle(DatabaseBackupService $backups): int
    {
        $path = $this->argument('path');
        if (! $path) $path = collect(Storage::disk(config('backup.disk'))->files(config('backup.path')))->filter(fn (string $file) => str_ends_with($file, '.sql.gz.enc'))->sortDesc()->first();
        if (! $path) { $this->error('No encrypted database backup was found.'); return self::FAILURE; }
        try {
            $backups->verify($path);
            $this->info("Backup verified: {$path}");
            return self::SUCCESS;
        } catch (Throwable $exception) {
            $this->error('Backup verification failed: '.$exception->getMessage());
            return self::FAILURE;
        }
    }
}
