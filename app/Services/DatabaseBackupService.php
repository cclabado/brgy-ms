<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\Process\Process;

class DatabaseBackupService
{
    public function __construct(private readonly BackupEncryption $encryption) {}

    public function create(): array
    {
        $temporaryDump = tempnam(storage_path('app'), 'bms-dump-');
        $temporaryEncrypted = tempnam(storage_path('app'), 'bms-encrypted-');
        if ($temporaryDump === false || $temporaryEncrypted === false) throw new RuntimeException('Unable to create temporary backup files.');

        try {
            $driver = config('database.default');
            match ($driver) {
                'mysql', 'mariadb' => $this->dumpMysql($temporaryDump),
                'sqlite' => $this->dumpSqlite($temporaryDump),
                default => throw new RuntimeException("Database backups are not implemented for the {$driver} driver."),
            };
            $this->encryption->encrypt($temporaryDump, $temporaryEncrypted);

            $filename = 'barangay-management-'.now()->format('Ymd-His').'.sql.gz.enc';
            $path = config('backup.path').'/'.$filename;
            $stream = fopen($temporaryEncrypted, 'rb');
            if (! is_resource($stream)) throw new RuntimeException('Unable to open the encrypted database backup.');
            try {
                if (! Storage::disk(config('backup.disk'))->put($path, $stream)) throw new RuntimeException('Unable to store the encrypted database backup.');
            } finally {
                fclose($stream);
            }

            $this->verify($path);
            $this->prune();

            return ['disk' => config('backup.disk'), 'path' => $path, 'size' => filesize($temporaryEncrypted), 'sha256' => hash_file('sha256', $temporaryEncrypted), 'driver' => $driver];
        } finally {
            @unlink($temporaryDump);
            @unlink($temporaryEncrypted);
        }
    }

    public function verify(string $path): bool
    {
        $stream = Storage::disk(config('backup.disk'))->readStream($path);
        if (! is_resource($stream)) throw new RuntimeException('Unable to read the encrypted backup.');
        try {
            return $this->encryption->decryptStream($stream);
        } finally {
            fclose($stream);
        }
    }

    public function decrypt(string $path, string $destination): void
    {
        $source = Storage::disk(config('backup.disk'))->readStream($path);
        $output = fopen($destination, 'wb');
        if (! is_resource($source) || ! is_resource($output)) throw new RuntimeException('Unable to open backup decryption streams.');
        @chmod($destination, 0600);
        try {
            $this->encryption->decryptStream($source, $output);
        } finally {
            fclose($source);
            fclose($output);
        }
    }

    private function dumpMysql(string $destination): void
    {
        $connection = config('database.connections.'.config('database.default'));
        $gzip = gzopen($destination, 'wb9');
        if ($gzip === false) throw new RuntimeException('Unable to create the compressed database dump.');
        $errors = '';
        $process = new Process([
            config('backup.mysqldump_path'), '--single-transaction', '--quick', '--skip-lock-tables', '--no-tablespaces',
            '--host='.$connection['host'], '--port='.(int) $connection['port'], '--user='.$connection['username'], $connection['database'],
        ]);
        $process->setTimeout(600);
        $process->setEnv(['MYSQL_PWD' => (string) ($connection['password'] ?? '')]);
        try {
            $process->run(function (string $type, string $buffer) use ($gzip, &$errors): void {
                if ($type === Process::OUT) gzwrite($gzip, $buffer); else $errors .= substr($buffer, 0, max(0, 4000 - strlen($errors)));
            });
        } finally {
            gzclose($gzip);
        }
        if (! $process->isSuccessful()) throw new RuntimeException('mysqldump failed: '.trim($errors));
    }

    private function dumpSqlite(string $destination): void
    {
        $database = config('database.connections.sqlite.database');
        if (! is_string($database) || $database === ':memory:' || ! is_file($database)) throw new RuntimeException('SQLite backup requires a persistent database file.');
        $source = fopen($database, 'rb');
        $gzip = gzopen($destination, 'wb9');
        if (! is_resource($source) || $gzip === false) throw new RuntimeException('Unable to open SQLite backup streams.');
        try {
            while (! feof($source)) {
                $chunk = fread($source, 1048576);
                if ($chunk === false) throw new RuntimeException('Unable to read the SQLite database.');
                if ($chunk !== '') gzwrite($gzip, $chunk);
            }
        } finally {
            fclose($source);
            gzclose($gzip);
        }
    }

    private function prune(): void
    {
        $disk = Storage::disk(config('backup.disk'));
        $cutoff = now()->subDays(max(1, (int) config('backup.retention_days')))->timestamp;
        foreach ($disk->files(config('backup.path')) as $file) {
            if (str_ends_with($file, '.sql.gz.enc') && $disk->lastModified($file) < $cutoff) $disk->delete($file);
        }
    }
}
