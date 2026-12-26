<?php
/**
 * بررسی سلامت بعد از جداسازی یا انتقال — برای مدیر غیر فنی.
 *
 * @package HamtaDbEngine
 */

namespace HamtaDbEngine\Verify;

use HamtaDbEngine\ConfigStore;
use HamtaDbEngine\DomainMap;
use HamtaDbEngine\Engine;
use HamtaDbEngine\I18n;
use HamtaDbEngine\Migrate\Migrator;

final class HealthCheck
{
    public static function run()
    {
        I18n::boot();
        $steps = array();
        $cfg   = ConfigStore::load();

        $steps[] = self::stepEngine($cfg);
        $steps[] = self::stepSiteReads();
        $steps[] = self::stepUsers();
        $steps[] = self::stepHttp(home_url('/'), I18n::t('st_home'));
        $steps[] = self::stepHttp(wp_login_url(), I18n::t('st_login'));
        $steps[] = self::stepHttp(admin_url('/'), I18n::t('st_admin'));

        if (class_exists('WooCommerce')) {
            $steps[] = self::stepWooProducts();
            $steps[] = self::stepWooOrders();
            $steps[] = self::stepWooSession();
        } else {
            $steps[] = self::item('woo_skip', true, I18n::t('st_woo_skip_t'), I18n::t('st_woo_skip_d'));
        }

        if (!empty($cfg['domains']['commerce']['database'])) {
            $copied = self::commerceCopyStarted($cfg);
            if ($copied || !empty($cfg['domains']['commerce']['enabled'])) {
                $steps[] = self::stepCommerceTables($cfg);
                $steps[] = self::stepCommerceCounts($cfg);
            }
        }

        if (!empty($cfg['enabled']) && !empty($cfg['verify']['baseline']['core'])) {
            $steps[] = self::stepPrimaryCounts($cfg);
        }

        $failed = array();
        $needManual = false;
        foreach ($steps as $step) {
            if (!empty($step['skip']) && empty($step['ok'])) {
                $needManual = true;
            }
            if (empty($step['ok']) && empty($step['skip'])) {
                $failed[] = $step['title'];
            }
        }

        $ok = count($failed) === 0;
        if ($ok && $needManual) {
            $summary = I18n::t('ok_manual');
        } elseif ($ok) {
            $summary = I18n::t('ok_summary');
        } else {
            $summary = I18n::t('bad_summary');
        }
        $result = array(
            'ok'      => $ok,
            'title'   => $ok ? I18n::t('ok_title') : I18n::t('bad_title'),
            'summary' => $summary,
            'failed'  => $failed,
            'steps'   => $steps,
            'checked_at' => gmdate('c'),
        );

        $cfg['verify']['last'] = $result;
        ConfigStore::save($cfg);

        return $result;
    }

    public static function snapshotBaseline()
    {
        global $wpdb;
        $base = array(
            'posts' => (int) $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->posts}"),
            'users' => (int) $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->users}"),
            'options' => (int) $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->options}"),
            'blogname' => (string) get_option('blogname'),
        );
        if (class_exists('WooCommerce')) {
            $base['products'] = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = 'product'");
            $orderTable = $wpdb->prefix . 'wc_orders';
            $like = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $orderTable));
            if ($like === $orderTable) {
                $base['orders'] = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$orderTable}");
            } else {
                $base['orders'] = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type IN ('shop_order','shop_order_placehold')");
            }
        }
        $cfg = ConfigStore::load();
        $cfg['verify']['baseline']['core'] = $base;
        ConfigStore::save($cfg);
        return $base;
    }

    public static function rollback()
    {
        I18n::boot();
        $cfg = ConfigStore::load();
        $cfg['enabled'] = false;
        if (isset($cfg['domains']['commerce'])) {
            $cfg['domains']['commerce']['enabled'] = false;
        }
        $cfg['split']['woocommerce'] = false;
        $out = array(
            'ok' => true,
            'title' => I18n::t('rb_title'),
            'summary' => I18n::t('rb_summary'),
            'failed' => array(),
            'steps' => array(),
            'checked_at' => gmdate('c'),
        );
        $cfg['verify']['rolled_back_at'] = gmdate('c');
        $cfg['verify']['last'] = $out;
        ConfigStore::save($cfg);
        return $out;
    }

    private static function commerceCopyStarted(array $cfg)
    {
        try {
            Engine::boot($cfg);
            $engine = Engine::instance();
            $dst = $engine->makeDriver($cfg['domains']['commerce']);
            if (!$dst->connect()) {
                return false;
            }
            foreach ($dst->listTables() as $table) {
                if (\HamtaDbEngine\Woo\CommerceCatalog::isCommerceTable($table)) {
                    return true;
                }
            }
        } catch (\Exception $e) {
            return false;
        }
        return false;
    }

    private static function stepEngine(array $cfg)
    {
        if (empty($cfg['enabled'])) {
            return self::item('engine', true, I18n::t('st_engine_off_t'), I18n::t('st_engine_off_d'));
        }
        try {
            $engine = Engine::instance();
            $ok = $engine->driver(DomainMap::CORE)->ping();
            if (!empty($cfg['domains']['commerce']['enabled'])) {
                $ok = $ok && $engine->driver(DomainMap::COMMERCE)->ping();
            }
            return self::item('engine', $ok, I18n::t('st_engine_on_t'), $ok ? I18n::t('st_engine_ok') : I18n::t('st_engine_bad'));
        } catch (\Exception $e) {
            return self::item('engine', false, I18n::t('st_engine_on_t'), I18n::t('st_engine_bad'));
        }
    }

    private static function stepSiteReads()
    {
        $name = get_option('blogname');
        $posts = get_posts(array('numberposts' => 1, 'post_status' => 'any'));
        $ok = ($name !== '' && $name !== false);
        $detail = $ok
            ? (I18n::t('st_reads_ok', array('name' => $name)) . (empty($posts) ? '' : I18n::t('st_reads_post')))
            : I18n::t('st_reads_bad');
        return self::item('reads', $ok, I18n::t('st_reads_t'), $detail);
    }

    private static function stepUsers()
    {
        $users = get_users(array('number' => 1, 'fields' => 'ID'));
        $ok = !empty($users);
        return self::item('users', $ok, I18n::t('st_users_t'), $ok ? I18n::t('st_users_ok') : I18n::t('st_users_bad'));
    }

    private static function stepHttp($url, $title)
    {
        $res = wp_remote_get($url, array('timeout' => 20, 'redirection' => 5, 'sslverify' => false));
        if (is_wp_error($res)) {
            return self::item(
                'http_' . md5($url),
                false,
                $title,
                I18n::t('st_http_skip'),
                true
            );
        }
        $code = (int) wp_remote_retrieve_response_code($res);
        $ok = ($code >= 200 && $code < 400);
        return self::item('http_' . md5($url), $ok, $title, $ok ? I18n::t('st_http_ok') : I18n::t('st_http_bad', array('code' => $code)));
    }

    private static function stepWooProducts()
    {
        if (!function_exists('wc_get_products')) {
            return self::item('woo_products', false, I18n::t('st_prod_t'), I18n::t('st_prod_off'));
        }
        $products = wc_get_products(array('limit' => 1, 'status' => 'publish', 'return' => 'ids'));
        $ok = is_array($products);
        return self::item('woo_products', $ok, I18n::t('st_prod_t'), $ok ? I18n::t('st_prod_ok') : I18n::t('st_prod_bad'));
    }

    private static function stepWooOrders()
    {
        if (!function_exists('wc_get_orders')) {
            return self::item('woo_orders', false, I18n::t('st_ord_t'), I18n::t('st_ord_off'));
        }
        $orders = wc_get_orders(array('limit' => 1, 'return' => 'ids'));
        $ok = is_array($orders);
        return self::item('woo_orders', $ok, I18n::t('st_ord_t'), $ok ? I18n::t('st_ord_ok') : I18n::t('st_ord_bad'));
    }

    private static function stepWooSession()
    {
        global $wpdb;
        $table = $wpdb->prefix . 'woocommerce_sessions';
        $found = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $table));
        if ($found !== $table) {
            return self::item('woo_session', true, I18n::t('st_cart_skip_t'), I18n::t('st_cart_skip_d'), true);
        }
        $key = 'mdm_health_' . wp_generate_password(8, false, false);
        $okWrite = $wpdb->query($wpdb->prepare(
            "INSERT INTO {$table} (session_key, session_value, session_expiry) VALUES (%s, %s, %d)",
            $key,
            'ok',
            time() + 600
        ));
        $val = $wpdb->get_var($wpdb->prepare("SELECT session_value FROM {$table} WHERE session_key = %s", $key));
        $wpdb->query($wpdb->prepare("DELETE FROM {$table} WHERE session_key = %s", $key));
        $ok = ($okWrite !== false && $val === 'ok');
        return self::item('woo_session', $ok, I18n::t('st_cart_t'), $ok ? I18n::t('st_cart_ok') : I18n::t('st_cart_bad'));
    }

    private static function stepCommerceTables(array $cfg)
    {
        Engine::boot($cfg);
        $engine = Engine::instance();
        $migrator = new Migrator($engine);
        $src = $migrator->commerceTablesOnCore();
        $dst = $engine->driver(DomainMap::COMMERCE)->listTables();
        $missing = array();
        foreach ($src as $table) {
            if (!in_array($table, $dst, true) && !$engine->driver(DomainMap::COMMERCE)->tableExists($table)) {
                $missing[] = $table;
            }
        }
        $ok = empty($missing);
        $detail = $ok
            ? I18n::t('st_tbl_ok', array('n' => count($src)))
            : I18n::t('st_tbl_bad', array('list' => implode(', ', $missing)));
        return self::item('commerce_tables', $ok, I18n::t('st_tbl_t'), $detail);
    }

    private static function stepCommerceCounts(array $cfg)
    {
        Engine::boot($cfg);
        $engine = Engine::instance();
        $core = $engine->driver(DomainMap::CORE);
        $comm = $engine->driver(DomainMap::COMMERCE);
        $migrator = new Migrator($engine);
        $mismatch = array();
        $checked = 0;
        foreach ($migrator->commerceTablesOnCore() as $table) {
            if (!$comm->tableExists($table)) {
                $mismatch[] = $table;
                continue;
            }
            $a = self::countRows($core, $table);
            $b = self::countRows($comm, $table);
            $checked++;
            if ($a !== $b) {
                $mismatch[] = $table . ' (' . $a . ' / ' . $b . ')';
            }
        }
        $ok = empty($mismatch);
        $detail = $ok
            ? I18n::t('st_cnt_ok', array('n' => $checked))
            : I18n::t('st_cnt_bad', array('list' => implode(', ', $mismatch)));
        return self::item('commerce_counts', $ok, I18n::t('st_cnt_t'), $detail);
    }

    private static function stepPrimaryCounts(array $cfg)
    {
        global $wpdb;
        $base = $cfg['verify']['baseline']['core'];
        $nowPosts = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->posts}");
        $nowUsers = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->users}");
        $ok = ($nowPosts === (int) $base['posts'] && $nowUsers === (int) $base['users']);
        $detail = $ok
            ? I18n::t('st_pri_ok')
            : I18n::t('st_pri_bad', array(
                'bp' => (int) $base['posts'],
                'bu' => (int) $base['users'],
                'np' => $nowPosts,
                'nu' => $nowUsers,
            ));
        return self::item('primary_counts', $ok, I18n::t('st_pri_t'), $detail);
    }

    private static function countRows($driver, $table)
    {
        $r = $driver->query('SELECT COUNT(*) AS c FROM `' . $table . '`');
        if (!$r->ok || empty($r->rows)) {
            return -1;
        }
        $row = $r->rows[0];
        if (isset($row->c)) {
            return (int) $row->c;
        }
        $vars = array_values(get_object_vars($row));
        return isset($vars[0]) ? (int) $vars[0] : -1;
    }

    private static function item($id, $ok, $title, $detail, $skip = false)
    {
        return array(
            'id'     => $id,
            'ok'     => (bool) $ok,
            'skip'   => (bool) $skip,
            'title'  => $title,
            'detail' => $detail,
        );
    }
}
