<?php
/**
 * Plugin Name: Multi Database Manager
 * Plugin URI: https://github.com/megavegas/multi-database-manager
 * Description: موتور چنددیتابیسه وردپرس با جداسازی حرفه‌ای ووکامرس و پشتیبانی از MySQL، PostgreSQL، SQLite، SQL Server و MongoDB
 * Version: 2.0.0
 * Author: مقداد عباسی حصوری
 * License: GPL v2 or later
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Text Domain: multi-database-manager
 */

if (!defined('ABSPATH')) {
    exit;
}

define('HAMTA_DB_ENGINE_VERSION', '2.0.0');
define('HAMTA_DB_ENGINE_FILE', __FILE__);
define('HAMTA_DB_ENGINE_DIR', plugin_dir_path(__FILE__));

require_once HAMTA_DB_ENGINE_DIR . 'src/Autoload.php';

register_activation_hook(__FILE__, 'hamta_db_engine_activate');
register_deactivation_hook(__FILE__, 'hamta_db_engine_deactivate');

function hamta_db_engine_activate()
{
    \HamtaDbEngine\Crypto::ensureKey();
    $cfg = \HamtaDbEngine\ConfigStore::load();
    if (!is_readable(\HamtaDbEngine\ConfigStore::path())) {
        $cfg['enabled'] = false;
        \HamtaDbEngine\ConfigStore::save($cfg);
    }
    \HamtaDbEngine\Bootstrap::installDropinFile();
}

function hamta_db_engine_deactivate()
{
    \HamtaDbEngine\Bootstrap::removeDropinFile();
}

add_action(
    'plugins_loaded',
    static function () {
        if (is_admin()) {
            \HamtaDbEngine\Admin\AdminPage::hooks();
        }
    }
);
