<?php
/**
 * تست‌های بدون وردپرس برای پارسر، دامنه، ترجمه و SQLite/MySQL.
 */

$root = dirname(__DIR__);
require_once $root . '/src/Autoload.php';

use HamtaDbEngine\DomainMap;
use HamtaDbEngine\Drivers\MysqlDriver;
use HamtaDbEngine\Drivers\PdoDriver;
use HamtaDbEngine\SqlTranslator;
use HamtaDbEngine\TableParser;
use HamtaDbEngine\Woo\CommerceCatalog;

$fail = 0;
$pass = 0;

function hamta_assert($cond, $msg)
{
    global $fail, $pass;
    if ($cond) {
        $pass++;
        echo "PASS  {$msg}\n";
    } else {
        $fail++;
        echo "FAIL  {$msg}\n";
    }
}

$tables = TableParser::tables("SELECT p.ID FROM wp_posts p INNER JOIN wp_wc_product_meta_lookup l ON l.product_id = p.ID WHERE p.post_type = 'product'");
hamta_assert(in_array('wp_posts', $tables, true), 'parser finds wp_posts');
hamta_assert(in_array('wp_wc_product_meta_lookup', $tables, true), 'parser finds lookup table');

hamta_assert(CommerceCatalog::isCommerceTable('wp_wc_orders'), 'wc_orders is commerce');
hamta_assert(CommerceCatalog::isCommerceTable('wp_woocommerce_sessions'), 'sessions is commerce');
hamta_assert(CommerceCatalog::isCommerceTable('wp_actionscheduler_actions'), 'scheduler is commerce');
hamta_assert(!CommerceCatalog::isCommerceTable('wp_posts'), 'posts stay core');
hamta_assert(!CommerceCatalog::isCommerceTable('wp_users'), 'users stay core');

$map = new DomainMap(array(
    'domains' => array('commerce' => array('enabled' => true)),
));
$route = $map->resolve(array('wp_posts', 'wp_wc_product_meta_lookup'));
hamta_assert($route['mode'] === 'mixed', 'product lookup join is mixed');
$route2 = $map->resolve(array('wp_woocommerce_sessions'));
hamta_assert($route2['domain'] === 'commerce', 'sessions route to commerce');

$tr = new SqlTranslator();
$pg = $tr->translate('SELECT `ID` FROM `wp_posts` WHERE `post_title` = \'a`b\' LIMIT 10, 20', 'pgsql');
hamta_assert(strpos($pg, '"wp_posts"') !== false, 'pgsql quotes identifiers');
hamta_assert(strpos($pg, 'LIMIT 20 OFFSET 10') !== false, 'pgsql limit rewrite');
hamta_assert(strpos($pg, "'a`b'") !== false, 'backtick inside string preserved');

$sl = $tr->translate('SELECT * FROM wp_options LIMIT 5, 10', 'sqlite');
hamta_assert(strpos($sl, 'LIMIT 10 OFFSET 5') !== false, 'sqlite limit rewrite');

$ss = $tr->translate('SELECT * FROM wp_options ORDER BY option_id LIMIT 5, 10', 'sqlsrv');
hamta_assert(strpos($ss, 'OFFSET 5 ROWS FETCH NEXT 10 ROWS ONLY') !== false, 'sqlsrv limit rewrite');

$ddl = $tr->translate('CREATE TABLE wp_x (ID bigint(20) NOT NULL AUTO_INCREMENT, name longtext, PRIMARY KEY (ID)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4', 'sqlite');
hamta_assert(stripos($ddl, 'ENGINE') === false, 'sqlite ddl drops engine');
hamta_assert(stripos($ddl, 'INTEGER') !== false && stripos($ddl, 'AUTO_INCREMENT') === false, 'sqlite autoincrement');

$sqliteFile = sys_get_temp_dir() . '/hamta-db-engine-test.sqlite';
if (file_exists($sqliteFile)) {
    unlink($sqliteFile);
}
$sqlite = new PdoDriver('sqlite', array('database' => $sqliteFile, 'engine' => 'sqlite'));
hamta_assert($sqlite->connect(), 'sqlite connect');
$r = $sqlite->query('CREATE TABLE wp_options (option_id INTEGER PRIMARY KEY AUTOINCREMENT, option_name TEXT, option_value TEXT)');
hamta_assert($r->ok, 'sqlite create table');
$r = $sqlite->query("INSERT INTO wp_options (option_name, option_value) VALUES ('blogname', 'Hamta')");
hamta_assert($r->ok && $r->insertId > 0, 'sqlite insert');
$r = $sqlite->query("SELECT option_value FROM wp_options WHERE option_name = 'blogname' LIMIT 1");
hamta_assert($r->ok && $r->rows && $r->rows[0]->option_value === 'Hamta', 'sqlite select');
$r = $sqlite->query('SHOW TABLES');
hamta_assert($r->ok && $r->rows, 'sqlite show tables intercept');
$r = $sqlite->query('SHOW COLUMNS FROM wp_options');
hamta_assert($r->ok && $r->rows, 'sqlite show columns intercept');
$sqlite->disconnect();
@unlink($sqliteFile);

$mysql = new MysqlDriver(array(
    'host'     => '127.0.0.1',
    'port'     => 3306,
    'username' => 'root',
    'password' => '',
    'database' => 'mysql',
    'charset'  => 'utf8mb4',
));
if ($mysql->connect()) {
    $r = $mysql->query('SELECT 1 AS ok');
    hamta_assert($r->ok && (string) $r->rows[0]->ok === '1', 'mysql select 1');
    $mysql->disconnect();
} else {
    echo "SKIP  mysql local root connect\n";
}

$fa = include $root . '/src/lang/fa.php';
$en = include $root . '/src/lang/en.php';
$ar = include $root . '/src/lang/ar.php';
hamta_assert(is_array($fa) && isset($fa['strings'], $fa['help']), 'fa pack loads');
$faKeys = array_keys($fa['strings']); sort($faKeys);
$enKeys = array_keys($en['strings']); sort($enKeys);
$arKeys = array_keys($ar['strings']); sort($arKeys);
hamta_assert($faKeys === $enKeys, 'en keys match fa');
hamta_assert($faKeys === $arKeys, 'ar keys match fa');
hamta_assert(count($fa['help']) === count($en['help']) && count($fa['help']) === count($ar['help']), 'help sections match');
hamta_assert(count($fa['help']) >= 8, 'help has operator sections');

echo "\n{$pass} passed, {$fail} failed\n";
exit($fail ? 1 : 0);
