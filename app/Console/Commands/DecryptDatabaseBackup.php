<?php

namespace App\Console\Commands;

use App\Services\DatabaseBackupService;
use Illuminate\Console\Command;
use Throwable;

class DecryptDatabaseBackup extends Command
{
    protected $signature = 'bms:backup-decrypt {path : Backup path on the configured disk} {output : Local output .sql.gz file} {--force : Replace an existing output file}';
    protected $description = 'Decrypt an authenticated database backup for controlled restoration';

    public function handle(DatabaseBackupService $backups): int
    {
        $output = $this->argument('output');
        if (file_exists($output) && ! $this->option('force')) { $this->error('Output already exists. Use --force to replace it.'); return self::FAILURE; }
        if (app()->isProduction() && ! $this->option('force')) { $this->error('Use --force to decrypt a backup in production.'); return self::FAILURE; }
        try {
            $backups->decrypt($this->argument('path'), $output);
            $this->warn("Decrypted backup written to {$output}. It contains sensitive data; restore it promptly and securely delete it afterward.");
            return self::SUCCESS;
        } catch (Throwable $exception) {
            @unlink($output);
            $this->error('Backup decryption failed: '.$exception->getMessage());
            return self::FAILURE;
        }
    }
}
