<?php
/**
 * بارگذار کلاس‌های موتور دیتابیس همتا.
 *
 * @package HamtaDbEngine
 */

if (!defined('HAMTA_DB_ENGINE_SRC')) {
    define('HAMTA_DB_ENGINE_SRC', __DIR__);
}

require_once __DIR__ . '/Compat.php';

spl_autoload_register(
    static function ($class) {
        $prefix = 'HamtaDbEngine\\';
        if (strpos($class, $prefix) !== 0) {
            return;
        }
        $rel  = str_replace('\\', '/', substr($class, strlen($prefix)));
        $file = HAMTA_DB_ENGINE_SRC . '/' . $rel . '.php';
        if (is_readable($file)) {
            require_once $file;
        }
    }
);
