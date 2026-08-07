<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class GenerateBackupKey extends Command
{
    protected $signature = 'bms:backup-key';
    protected $description = 'Generate a dedicated encryption key for database backups';

    public function handle(): int
    {
        $this->warn('Store this value in BMS_BACKUP_ENCRYPTION_KEY and in a separate secure password manager. It will not be shown again.');
        $this->line('base64:'.base64_encode(random_bytes(SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_KEYBYTES)));
        return self::SUCCESS;
    }
}
