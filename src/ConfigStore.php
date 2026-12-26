<?php
/**
 * تنظیمات فایل‌محور — قبل از اتصال وردپرس خوانده می‌شود.
 *
 * @package HamtaDbEngine
 */

namespace HamtaDbEngine;

final class ConfigStore
{
    public static function path()
    {
        if (defined('HAMTA_DB_ENGINE_CONFIG')) {
            return HAMTA_DB_ENGINE_CONFIG;
        }
        $base = defined('WP_CONTENT_DIR') ? WP_CONTENT_DIR : dirname(__DIR__, 3);
        return rtrim($base, '/\\') . '/hamta-db-engine-config.php';
    }

    public static function defaults()
    {
        $engine = 'mysql';
        $host   = defined('DB_HOST') ? DB_HOST : '127.0.0.1';
        $name   = defined('DB_NAME') ? DB_NAME : '';
        $user   = defined('DB_USER') ? DB_USER : '';
        $pass   = defined('DB_PASSWORD') ? DB_PASSWORD : '';
        $prefix = isset($GLOBALS['table_prefix']) ? (string) $GLOBALS['table_prefix'] : 'wp_';

        return array(
            'enabled' => false,
            'prefix'  => $prefix,
            'primary' => array(
                'engine'   => $engine,
                'host'     => $host,
                'port'     => 3306,
                'database' => $name,
                'username' => $user,
                'password' => $pass,
                'charset'  => 'utf8mb4',
                'schema'   => 'public',
            ),
            'domains' => array(
                'commerce' => array(
                    'enabled'  => false,
                    'engine'   => 'mysql',
                    'host'     => $host,
                    'port'     => 3306,
                    'database' => $name !== '' ? $name . '_commerce' : '',
                    'username' => $user,
                    'password' => $pass,
                    'charset'  => 'utf8mb4',
                    'schema'   => 'public',
                ),
            ),
            'split'   => array(
                'woocommerce'         => false,
                'keep_source_tables'  => true,
                'allow_cross_engine'  => false,
            ),
            'verify'  => array(
                'baseline' => array(),
                'last'     => null,
            ),
            'ui_lang' => '',
        );
    }

    public static function load()
    {
        $path = self::path();
        $cfg  = self::defaults();
        if (is_readable($path)) {
            $loaded = include $path;
            if (is_array($loaded)) {
                $cfg = self::merge($cfg, $loaded);
            }
        }
        $cfg['primary']['password'] = Crypto::decrypt(isset($cfg['primary']['password']) ? $cfg['primary']['password'] : '');
        if (isset($cfg['domains']['commerce']['password'])) {
            $cfg['domains']['commerce']['password'] = Crypto::decrypt($cfg['domains']['commerce']['password']);
        }
        return $cfg;
    }

    public static function save(array $cfg)
    {
        $path = self::path();
        $out  = $cfg;
        if (!empty($out['primary']['password']) && strpos((string) $out['primary']['password'], 'enc:') !== 0) {
            $out['primary']['password'] = Crypto::encrypt($out['primary']['password']);
        }
        if (!empty($out['domains']['commerce']['password']) && strpos((string) $out['domains']['commerce']['password'], 'enc:') !== 0) {
            $out['domains']['commerce']['password'] = Crypto::encrypt($out['domains']['commerce']['password']);
        }

        $export = var_export($out, true);
        $php    = "<?php\n/**\n * Hamta DB Engine config — do not expose.\n */\nif (!defined('ABSPATH') && !defined('HAMTA_DB_ENGINE_BOOT')) {\n    exit;\n}\nreturn {$export};\n";

        $dir = dirname($path);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        $tmp = $path . '.tmp';
        if (file_put_contents($tmp, $php, LOCK_EX) === false) {
            return false;
        }
        @chmod($tmp, 0600);
        return rename($tmp, $path);
    }

    public static function merge(array $base, array $over)
    {
        foreach ($over as $k => $v) {
            if (is_array($v) && isset($base[$k]) && is_array($base[$k])) {
                $base[$k] = self::merge($base[$k], $v);
            } else {
                $base[$k] = $v;
            }
        }
        return $base;
    }

    public static function engines()
    {
        return array(
            'mysql'  => 'MySQL / MariaDB',
            'pgsql'  => 'PostgreSQL',
            'sqlite' => 'SQLite',
            'sqlsrv' => 'SQL Server',
            'mongo'  => 'MongoDB',
        );
    }

    public static function defaultPort($engine)
    {
        $map = array(
            'mysql'  => 3306,
            'pgsql'  => 5432,
            'sqlite' => 0,
            'sqlsrv' => 1433,
            'mongo'  => 27017,
        );
        return isset($map[$engine]) ? $map[$engine] : 3306;
    }
}
