<?php
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

$dropin = WP_CONTENT_DIR . '/db.php';
if (is_readable($dropin) && strpos((string) file_get_contents($dropin), 'HAMTA_DB_ENGINE_DROPIN') !== false) {
    unlink($dropin);
}
