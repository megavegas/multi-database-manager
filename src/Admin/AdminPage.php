<?php
/**
 * پنل مدیریت موتور دیتابیس همتا.
 *
 * @package HamtaDbEngine
 */

namespace HamtaDbEngine\Admin;

use HamtaDbEngine\Bootstrap;
use HamtaDbEngine\ConfigStore;
use HamtaDbEngine\DomainMap;
use HamtaDbEngine\Engine;
use HamtaDbEngine\Migrate\Migrator;

final class AdminPage
{
    public static function hooks()
    {
        add_action('admin_menu', array(__CLASS__, 'menu'));
        add_action('admin_enqueue_scripts', array(__CLASS__, 'assets'));
        add_action('admin_post_hamta_db_engine_save', array(__CLASS__, 'save'));
        add_action('wp_ajax_hamta_db_engine_test', array(__CLASS__, 'ajaxTest'));
        add_action('wp_ajax_hamta_db_engine_migrate', array(__CLASS__, 'ajaxMigrate'));
    }

    public static function menu()
    {
        add_menu_page(
            'موتور دیتابیس همتا',
            'موتور دیتابیس',
            'manage_options',
            'hamta-db-engine',
            array(__CLASS__, 'render'),
            'dashicons-database',
            81
        );
    }

    public static function assets($hook)
    {
        if ($hook !== 'toplevel_page_hamta-db-engine') {
            return;
        }
        $url = plugin_dir_url(dirname(__DIR__, 2) . '/multi-database-manager.php');
        wp_enqueue_style('hamta-db-engine', $url . 'assets/admin.css', array(), '2.0.0');
        wp_enqueue_script('hamta-db-engine', $url . 'assets/admin.js', array(), '2.0.0', true);
        wp_localize_script(
            'hamta-db-engine',
            'HamtaDbEngineAdmin',
            array(
                'ajax'  => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('hamta_db_engine'),
            )
        );
    }

    public static function render()
    {
        if (!current_user_can('manage_options')) {
            return;
        }
        $cfg     = ConfigStore::load();
        $engines = ConfigStore::engines();
        $tab     = isset($_GET['tab']) ? sanitize_key(wp_unslash($_GET['tab'])) : 'dash';
        $notice  = isset($_GET['hamta_db_msg']) ? sanitize_text_field(wp_unslash($_GET['hamta_db_msg'])) : '';
        include dirname(__DIR__) . '/Admin/views/page.php';
    }

    public static function save()
    {
        if (!current_user_can('manage_options')) {
            wp_die('forbidden');
        }
        check_admin_referer('hamta_db_engine_save');

        $cfg = ConfigStore::load();
        $cfg['enabled'] = !empty($_POST['enabled']);
        $cfg['primary'] = self::readConn('primary', $cfg['primary']);
        $cfg['domains']['commerce'] = self::readConn('commerce', $cfg['domains']['commerce']);
        $cfg['domains']['commerce']['enabled'] = !empty($_POST['commerce_enabled']);
        $cfg['split']['woocommerce']        = !empty($_POST['commerce_enabled']);
        $cfg['split']['allow_cross_engine'] = !empty($_POST['allow_cross_engine']);
        $cfg['split']['keep_source_tables'] = !empty($_POST['keep_source_tables']);

        ConfigStore::save($cfg);

        if (!empty($cfg['enabled'])) {
            Bootstrap::installDropinFile();
        }

        $tab = isset($_POST['tab']) ? sanitize_key(wp_unslash($_POST['tab'])) : 'dash';
        wp_safe_redirect(admin_url('admin.php?page=hamta-db-engine&tab=' . $tab . '&hamta_db_msg=' . rawurlencode('تنظیمات ذخیره شد')));
        exit;
    }

    public static function ajaxTest()
    {
        if (!current_user_can('manage_options')) {
            wp_send_json_error('forbidden', 403);
        }
        check_ajax_referer('hamta_db_engine', 'nonce');
        $which = isset($_POST['which']) ? sanitize_key(wp_unslash($_POST['which'])) : 'primary';
        $cfg   = ConfigStore::load();
        $conn  = $which === 'commerce' ? $cfg['domains']['commerce'] : $cfg['primary'];
        if (!empty($_POST['engine'])) {
            $conn['engine']   = sanitize_key(wp_unslash($_POST['engine']));
            $conn['host']     = sanitize_text_field(wp_unslash($_POST['host']));
            $conn['port']     = (int) $_POST['port'];
            $conn['database'] = sanitize_text_field(wp_unslash($_POST['database']));
            $conn['username'] = sanitize_text_field(wp_unslash($_POST['username']));
            if (isset($_POST['password']) && $_POST['password'] !== '') {
                $conn['password'] = (string) wp_unslash($_POST['password']);
            }
        }
        $engine = Engine::instance();
        $driver = $engine->makeDriver($conn);
        $ok     = $driver->connect() && $driver->ping();
        if ($ok) {
            wp_send_json_success(array('info' => $driver->serverInfo(), 'tables' => count($driver->listTables())));
        }
        wp_send_json_error(array('message' => 'اتصال برقرار نشد'));
    }

    public static function ajaxMigrate()
    {
        if (!current_user_can('manage_options')) {
            wp_send_json_error('forbidden', 403);
        }
        check_ajax_referer('hamta_db_engine', 'nonce');
        $mode = isset($_POST['mode']) ? sanitize_key(wp_unslash($_POST['mode'])) : 'commerce';
        $dry  = !empty($_POST['dry']);
        $cfg  = ConfigStore::load();
        Engine::boot($cfg);
        $engine   = Engine::instance();
        $migrator = new Migrator($engine);

        if ($mode === 'commerce') {
            if (empty($cfg['domains']['commerce']['database'])) {
                wp_send_json_error(array('message' => 'دیتابیس فروشگاه تعریف نشده'));
            }
            $cfg['domains']['commerce']['enabled'] = true;
            Engine::boot($cfg);
            $migrator = new Migrator(Engine::instance());
            wp_send_json_success($migrator->copyCommerce(200, $dry));
        }

        if ($mode === 'primary') {
            $target = Engine::instance()->makeDriver($cfg['primary']);
            if (!$target->connect()) {
                wp_send_json_error(array('message' => 'اتصال مقصد برقرار نشد'));
            }
            wp_send_json_success($migrator->copyAllCoreToPrimary($target, 200, $dry));
        }

        wp_send_json_error(array('message' => 'حالت انتقال نامعتبر است'));
    }

    private static function readConn($prefix, array $current)
    {
        $engine = isset($_POST[$prefix . '_engine']) ? sanitize_key(wp_unslash($_POST[$prefix . '_engine'])) : $current['engine'];
        $pass   = isset($_POST[$prefix . '_password']) ? (string) wp_unslash($_POST[$prefix . '_password']) : '';
        return array(
            'engine'   => $engine,
            'host'     => isset($_POST[$prefix . '_host']) ? sanitize_text_field(wp_unslash($_POST[$prefix . '_host'])) : $current['host'],
            'port'     => isset($_POST[$prefix . '_port']) ? (int) $_POST[$prefix . '_port'] : (int) $current['port'],
            'database' => isset($_POST[$prefix . '_database']) ? sanitize_text_field(wp_unslash($_POST[$prefix . '_database'])) : $current['database'],
            'username' => isset($_POST[$prefix . '_username']) ? sanitize_text_field(wp_unslash($_POST[$prefix . '_username'])) : $current['username'],
            'password' => $pass !== '' ? $pass : $current['password'],
            'charset'  => 'utf8mb4',
            'schema'   => isset($current['schema']) ? $current['schema'] : 'public',
            'enabled'  => !empty($current['enabled']),
        );
    }
}
