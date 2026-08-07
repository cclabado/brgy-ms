<?php

namespace Tests\Feature;

use App\Services\DatabaseBackupService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class DatabaseBackupTest extends TestCase
{
    use RefreshDatabase;

    private string $sourceDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('backup-test');
        $this->sourceDatabase = tempnam(storage_path('app'), 'sqlite-backup-test-');
        file_put_contents($this->sourceDatabase, "SQLite format 3\0".random_bytes(4096));
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => $this->sourceDatabase,
            'backup.disk' => 'backup-test',
            'backup.path' => 'backups/database',
            'backup.retention_days' => 30,
            'backup.encryption_key' => 'base64:'.base64_encode(str_repeat('k', 32)),
        ]);
    }

    protected function tearDown(): void
    {
        @unlink($this->sourceDatabase);
        parent::tearDown();
    }

    public function test_database_backup_is_encrypted_verified_and_recoverable(): void
    {
        $result = app(DatabaseBackupService::class)->create();
        Storage::disk('backup-test')->assertExists($result['path']);
        $encrypted = Storage::disk('backup-test')->get($result['path']);
        $this->assertStringStartsWith('BMSBACKUP1', $encrypted);
        $this->assertStringNotContainsString('SQLite format 3', $encrypted);
        $this->assertTrue(app(DatabaseBackupService::class)->verify($result['path']));

        $decrypted = tempnam(storage_path('app'), 'sqlite-decrypted-test-');
        app(DatabaseBackupService::class)->decrypt($result['path'], $decrypted);
        $this->assertSame(file_get_contents($this->sourceDatabase), gzdecode(file_get_contents($decrypted)));
        @unlink($decrypted);
    }

    public function test_wrong_key_or_modified_backup_fails_authentication(): void
    {
        $result = app(DatabaseBackupService::class)->create();
        $contents = Storage::disk('backup-test')->get($result['path']);
        $contents[strlen($contents) - 5] = chr(ord($contents[strlen($contents) - 5]) ^ 1);
        Storage::disk('backup-test')->put($result['path'], $contents);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('authentication failed');
        app(DatabaseBackupService::class)->verify($result['path']);
    }

    public function test_old_encrypted_backups_are_pruned_after_a_successful_backup(): void
    {
        $oldPath = 'backups/database/old.sql.gz.enc';
        Storage::disk('backup-test')->put($oldPath, 'old');
        touch(Storage::disk('backup-test')->path($oldPath), now()->subDays(31)->timestamp);

        app(DatabaseBackupService::class)->create();

        Storage::disk('backup-test')->assertMissing($oldPath);
    }

    public function test_backup_commands_fail_closed_without_a_valid_key(): void
    {
        config(['backup.encryption_key' => null]);
        $this->artisan('bms:backup-database')->assertFailed()->expectsOutput('Database backup failed. Review the application log for details.');
    }
}
