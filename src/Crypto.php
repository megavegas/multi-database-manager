<?php
/**
 * رمزنگاری رمز دیتابیس با کلید فایل جدا از salt وردپرس.
 *
 * @package HamtaDbEngine
 */

namespace HamtaDbEngine;

final class Crypto
{
    public static function keyPath()
    {
        if (defined('HAMTA_DB_ENGINE_KEY_FILE')) {
            return HAMTA_DB_ENGINE_KEY_FILE;
        }
        $base = defined('WP_CONTENT_DIR') ? WP_CONTENT_DIR : dirname(__DIR__, 3);
        return rtrim($base, '/\\') . '/hamta-db-engine.key';
    }

    public static function ensureKey()
    {
        $path = self::keyPath();
        if (is_readable($path)) {
            $key = trim((string) file_get_contents($path));
            if (strlen($key) >= 32) {
                return $key;
            }
        }
        $key = bin2hex(random_bytes(32));
        $dir = dirname($path);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        file_put_contents($path, $key, LOCK_EX);
        @chmod($path, 0600);
        return $key;
    }

    public static function encrypt($plain)
    {
        $plain = (string) $plain;
        if ($plain === '') {
            return '';
        }
        $key = hash('sha256', self::ensureKey(), true);
        $iv  = random_bytes(16);
        $raw = openssl_encrypt($plain, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv);
        if ($raw === false) {
            return '';
        }
        return 'enc:' . base64_encode($iv . $raw);
    }

    public static function decrypt($blob)
    {
        $blob = (string) $blob;
        if ($blob === '') {
            return '';
        }
        if (strpos($blob, 'enc:') !== 0) {
            return $blob;
        }
        $bin = base64_decode(substr($blob, 4), true);
        if ($bin === false || strlen($bin) < 17) {
            return '';
        }
        $key = hash('sha256', self::ensureKey(), true);
        $iv  = substr($bin, 0, 16);
        $raw = substr($bin, 16);
        $out = openssl_decrypt($raw, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv);
        return $out === false ? '' : $out;
    }
}
