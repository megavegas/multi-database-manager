<?php
if (!defined('ABSPATH') && !defined('HAMTA_DB_ENGINE_BOOT')) {
    exit;
}

return array(
    'enabled' => false,
    'prefix'  => 'wp_',
    'primary' => array(
        'engine'   => 'mysql',
        'host'     => '127.0.0.1',
        'port'     => 3306,
        'database' => 'wordpress',
        'username' => 'wp',
        'password' => '',
        'charset'  => 'utf8mb4',
        'schema'   => 'public',
    ),
    'domains' => array(
        'commerce' => array(
            'enabled'  => false,
            'engine'   => 'mysql',
            'host'     => '127.0.0.1',
            'port'     => 3306,
            'database' => 'wordpress_commerce',
            'username' => 'wp',
            'password' => '',
            'charset'  => 'utf8mb4',
            'schema'   => 'public',
        ),
    ),
    'split' => array(
        'woocommerce'        => false,
        'keep_source_tables' => true,
        'allow_cross_engine' => false,
    ),
);
