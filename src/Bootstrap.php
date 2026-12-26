<?php
/**
 * راه‌اندازی drop-in قبل از ساخته شدن wpdb پیش‌فرض.
 *
 * @package HamtaDbEngine
 */

namespace HamtaDbEngine;

final class Bootstrap
{
    public static function installDropin()
    {
        if (!defined('HAMTA_DB_ENGINE_BOOT')) {
            define('HAMTA_DB_ENGINE_BOOT', true);
        }

        $config = ConfigStore::load();
        if (empty($config['enabled'])) {
            return;
        }

        Engine::boot($config);

        $user = defined('DB_USER') ? DB_USER : $config['primary']['username'];
        $pass = defined('DB_PASSWORD') ? DB_PASSWORD : $config['primary']['password'];
        $name = defined('DB_NAME') ? DB_NAME : $config['primary']['database'];
        $host = defined('DB_HOST') ? DB_HOST : $config['primary']['host'];

        $GLOBALS['wpdb'] = new WpdbBridge($user, $pass, $name, $host);
    }

    public static function pluginDir()
    {
        return dirname(__DIR__);
    }

    public static function dropinSource()
    {
        return self::pluginDir() . '/drop-in/db.php';
    }

    public static function dropinTarget()
    {
        return (defined('WP_CONTENT_DIR') ? WP_CONTENT_DIR : dirname(self::pluginDir(), 1)) . '/db.php';
    }

    public static function installDropinFile()
    {
        $src = self::dropinSource();
        $dst = self::dropinTarget();
        if (!is_readable($src)) {
            return false;
        }
        if (is_readable($dst)) {
            $cur = (string) file_get_contents($dst);
            if (strpos($cur, 'HAMTA_DB_ENGINE_DROPIN') === false) {
                return false;
            }
        }
        return (bool) copy($src, $dst);
    }

    public static function removeDropinFile()
    {
        $dst = self::dropinTarget();
        if (!is_readable($dst)) {
            return true;
        }
        $cur = (string) file_get_contents($dst);
        if (strpos($cur, 'HAMTA_DB_ENGINE_DROPIN') === false) {
            return false;
        }
        return unlink($dst);
    }
}
