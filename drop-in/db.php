<?php
/**
 * Hamta DB Engine drop-in.
 * Marker: HAMTA_DB_ENGINE_DROPIN
 *
 * WordPress این فایل را به‌جای ساخت wpdb پیش‌فرض بارگذاری می‌کند.
 */

if (!defined('HAMTA_DB_ENGINE_DROPIN')) {
    define('HAMTA_DB_ENGINE_DROPIN', true);
}

$hamta_db_engine_candidates = array();
if (defined('HAMTA_DB_ENGINE_PATH')) {
    $hamta_db_engine_candidates[] = HAMTA_DB_ENGINE_PATH;
}
if (defined('WP_CONTENT_DIR')) {
    $hamta_db_engine_candidates[] = WP_CONTENT_DIR . '/plugins/multi-database-manager';
    $hamta_db_engine_candidates[] = WP_CONTENT_DIR . '/plugins/hamta-db-engine';
    $hamta_db_engine_candidates[] = WP_CONTENT_DIR . '/mu-plugins/multi-database-manager';
    $hamta_db_engine_candidates[] = WP_CONTENT_DIR . '/mu-plugins/hamta-db-engine';
}
$hamta_db_engine_candidates[] = dirname(__FILE__) . '/plugins/multi-database-manager';
$hamta_db_engine_candidates[] = dirname(__FILE__) . '/plugins/hamta-db-engine';

$hamta_db_engine_dir = '';
foreach ($hamta_db_engine_candidates as $hamta_db_engine_candidate) {
    if (is_readable($hamta_db_engine_candidate . '/src/Autoload.php')) {
        $hamta_db_engine_dir = $hamta_db_engine_candidate;
        break;
    }
}

if ($hamta_db_engine_dir !== '') {
    require_once $hamta_db_engine_dir . '/src/Autoload.php';
    \HamtaDbEngine\Bootstrap::installDropin();
}
