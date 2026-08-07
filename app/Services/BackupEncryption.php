<?php

namespace App\Services;

use RuntimeException;

class BackupEncryption
{
    private const MAGIC = 'BMSBACKUP1';
    private const CHUNK_SIZE = 1048576;

    public function encrypt(string $sourcePath, string $destinationPath): void
    {
        $source = fopen($sourcePath, 'rb');
        $destination = fopen($destinationPath, 'wb');
        if (! is_resource($source) || ! is_resource($destination)) throw new RuntimeException('Unable to open backup encryption streams.');

        try {
            [$state, $header] = sodium_crypto_secretstream_xchacha20poly1305_init_push($this->key());
            fwrite($destination, self::MAGIC.$header);
            while (! feof($source)) {
                $chunk = fread($source, self::CHUNK_SIZE);
                if ($chunk === false) throw new RuntimeException('Unable to read the database dump.');
                if ($chunk === '') break;
                $ciphertext = sodium_crypto_secretstream_xchacha20poly1305_push($state, $chunk, '', SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_MESSAGE);
                fwrite($destination, pack('N', strlen($ciphertext)).$ciphertext);
            }
            $final = sodium_crypto_secretstream_xchacha20poly1305_push($state, '', '', SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_FINAL);
            fwrite($destination, pack('N', strlen($final)).$final);
        } finally {
            fclose($source);
            fclose($destination);
        }
    }

    /** @param resource $encrypted @param resource|null $destination */
    public function decryptStream($encrypted, $destination = null): bool
    {
        $magic = $this->readExact($encrypted, strlen(self::MAGIC));
        if ($magic !== self::MAGIC) throw new RuntimeException('The file is not a Barangay Management System backup.');
        $header = $this->readExact($encrypted, SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_HEADERBYTES);
        $state = sodium_crypto_secretstream_xchacha20poly1305_init_pull($header, $this->key());
        $finalSeen = false;

        while (! feof($encrypted)) {
            $lengthBytes = fread($encrypted, 4);
            if ($lengthBytes === '' || $lengthBytes === false) break;
            if (strlen($lengthBytes) !== 4) throw new RuntimeException('The encrypted backup is truncated.');
            $length = unpack('Nlength', $lengthBytes)['length'];
            if ($length < SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_ABYTES || $length > self::CHUNK_SIZE + SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_ABYTES) throw new RuntimeException('The encrypted backup contains an invalid chunk.');
            $ciphertext = $this->readExact($encrypted, $length);
            $result = sodium_crypto_secretstream_xchacha20poly1305_pull($state, $ciphertext);
            if ($result === false) throw new RuntimeException('Backup authentication failed. The file or encryption key is invalid.');
            [$plaintext, $tag] = $result;
            if ($destination && $plaintext !== '' && fwrite($destination, $plaintext) === false) throw new RuntimeException('Unable to write the decrypted backup.');
            if ($tag === SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_FINAL) {
                $finalSeen = true;
                if (! feof($encrypted) && fread($encrypted, 1) !== '') throw new RuntimeException('Unexpected data follows the encrypted backup.');
                break;
            }
        }

        if (! $finalSeen) throw new RuntimeException('The encrypted backup is incomplete.');
        return true;
    }

    private function key(): string
    {
        $configured = (string) config('backup.encryption_key');
        if (! str_starts_with($configured, 'base64:')) throw new RuntimeException('BMS_BACKUP_ENCRYPTION_KEY must be a base64-encoded key.');
        $key = base64_decode(substr($configured, 7), true);
        if ($key === false || strlen($key) !== SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_KEYBYTES) throw new RuntimeException('BMS_BACKUP_ENCRYPTION_KEY must decode to exactly 32 bytes.');
        return $key;
    }

    /** @param resource $stream */
    private function readExact($stream, int $length): string
    {
        $value = '';
        while (strlen($value) < $length && ! feof($stream)) {
            $chunk = fread($stream, $length - strlen($value));
            if ($chunk === false) throw new RuntimeException('Unable to read the encrypted backup.');
            $value .= $chunk;
        }
        if (strlen($value) !== $length) throw new RuntimeException('The encrypted backup is truncated.');
        return $value;
    }
}
