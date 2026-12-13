<?php

namespace App\Support;

use RuntimeException;

class AesCrypto
{
    private const ALGO_BY_LENGTH = [
        16 => 'AES-128-CBC',
        24 => 'AES-192-CBC',
        32 => 'AES-256-CBC',
    ];

    public static function key(): string
    {
        $key = (string) config('services.aes.key', '');
        if (! isset(self::ALGO_BY_LENGTH[strlen($key)])) {
            throw new RuntimeException('AES_DB_KEY harus tepat 16, 24, atau 32 byte.');
        }
        return $key;
    }

    public static function encrypt(string $plainText): string
    {
        $key = self::key();
        $algo = self::ALGO_BY_LENGTH[strlen($key)];
        $iv = random_bytes(16);

        $cipherRaw = openssl_encrypt($plainText, $algo, $key, OPENSSL_RAW_DATA, $iv);

        if ($cipherRaw === false) {
            throw new RuntimeException('Proses enkripsi AES gagal.');
        }

        return base64_encode($iv) . ':' . base64_encode($cipherRaw);
    }

    public static function decrypt(?string $encryptedText): ?string
    {
        if ($encryptedText === null || $encryptedText === '' || substr_count($encryptedText, ':') !== 1) {
            return null;
        }

        [$ivB64, $cipherB64] = explode(':', $encryptedText, 2);
        $iv = base64_decode($ivB64, true);
        $cipherRaw = base64_decode($cipherB64, true);

        if ($iv === false || strlen($iv) !== 16 || $cipherRaw === false || $cipherRaw === '') {
            return null;
        }

        $key = self::key();
        $algo = self::ALGO_BY_LENGTH[strlen($key)];
        $plain = openssl_decrypt($cipherRaw, $algo, $key, OPENSSL_RAW_DATA, $iv);

        return $plain === false ? null : $plain;
    }

    public static function pastikanTerenkripsi(mixed $rawDbValue, ?string $plainFallback): ?string
    {
        $raw = $rawDbValue === null ? '' : (string) $rawDbValue;
        if ($raw !== '' && self::decrypt($raw) !== null) {
            return $raw;
        }

        if ($plainFallback !== null && $plainFallback !== '') {
            return self::encrypt($plainFallback);
        }

        return null;
    } 
}