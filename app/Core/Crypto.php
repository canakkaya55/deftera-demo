<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Hassas ayarların (entegratör şifresi vb.) veritabanında şifreli saklanması.
 * AES-256-GCM, anahtar: storage/app.key (ilk kullanımda otomatik üretilir, yedeklenmelidir).
 */
final class Crypto
{
    public static function encrypt(string $plain): string
    {
        $iv = random_bytes(12);
        $tag = '';
        $cipher = openssl_encrypt($plain, 'aes-256-gcm', self::key(), OPENSSL_RAW_DATA, $iv, $tag);
        return 'enc:' . base64_encode($iv . $tag . $cipher);
    }

    public static function decrypt(?string $value): string
    {
        $value = (string)$value;
        if (!str_starts_with($value, 'enc:')) {
            return $value;
        }
        $raw = base64_decode(substr($value, 4), true);
        if ($raw === false || strlen($raw) < 28) {
            return '';
        }
        $plain = openssl_decrypt(substr($raw, 28), 'aes-256-gcm', self::key(), OPENSSL_RAW_DATA, substr($raw, 0, 12), substr($raw, 12, 16));
        return $plain === false ? '' : $plain;
    }

    private static function key(): string
    {
        $file = STORAGE_PATH . '/app.key';
        if (!is_file($file)) {
            file_put_contents($file, base64_encode(random_bytes(32)));
            @chmod($file, 0600);
        }
        return base64_decode(trim((string)file_get_contents($file)));
    }
}
