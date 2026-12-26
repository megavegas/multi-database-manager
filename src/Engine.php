<?php
/**
 * موتور مرکزی: اتصال، مسیریابی جدول، ترجمه گویش.
 *
 * @package HamtaDbEngine
 */

namespace HamtaDbEngine;

use HamtaDbEngine\Drivers\DriverInterface;
use HamtaDbEngine\Drivers\MongoDriver;
use HamtaDbEngine\Drivers\MysqlDriver;
use HamtaDbEngine\Drivers\PdoDriver;
use HamtaDbEngine\Woo\CommerceCatalog;

final class Engine
{
    /** @var self|null */
    private static $instance;

    /** @var array */
    private $config;

    /** @var DomainMap */
    private $map;

    /** @var array<string,DriverInterface> */
    private $drivers = array();

    /** @var int */
    private $foundRows = 0;

    /** @var string */
    public $lastRoute = 'core';

    public static function instance()
    {
        if (!self::$instance) {
            self::$instance = new self(ConfigStore::load());
        }
        return self::$instance;
    }

    public static function boot(array $config)
    {
        self::$instance = new self($config);
        return self::$instance;
    }

    public static function reset()
    {
        self::$instance = null;
    }

    private function __construct(array $config)
    {
        $this->config = $config;
        $this->map    = new DomainMap($config);
    }

    public function config()
    {
        return $this->config;
    }

    public function enabled()
    {
        return !empty($this->config['enabled']);
    }

    public function primaryEngine()
    {
        return isset($this->config['primary']['engine']) ? $this->config['primary']['engine'] : 'mysql';
    }

    /**
     * @return DriverInterface
     */
    public function driver($domain = DomainMap::CORE)
    {
        if (isset($this->drivers[$domain])) {
            return $this->drivers[$domain];
        }
        $cfg = $domain === DomainMap::COMMERCE && $this->map->commerceEnabled()
            ? $this->config['domains']['commerce']
            : $this->config['primary'];
        $this->drivers[$domain] = $this->makeDriver($cfg);
        $this->drivers[$domain]->connect();
        return $this->drivers[$domain];
    }

    public function makeDriver(array $cfg)
    {
        $engine = isset($cfg['engine']) ? strtolower($cfg['engine']) : 'mysql';
        if ($engine === 'mysql') {
            return new MysqlDriver($cfg);
        }
        if ($engine === 'mongo') {
            return new MongoDriver($cfg);
        }
        return new PdoDriver($engine, $cfg);
    }

    public function lastFoundRows()
    {
        return (int) $this->foundRows;
    }

    public function query($sql)
    {
        $sql    = (string) $sql;
        $tables = TableParser::tables($sql);
        $route  = $this->map->resolve($tables);
        $this->lastRoute = $route['mode'] . ':' . implode(',', $route['domains']);

        if ($route['mode'] === 'single') {
            $driver = $this->driver($route['domain']);
            $result = $driver->query($sql);
            $this->foundRows = $driver->lastFoundRows();
            return $result;
        }

        return $this->queryMixed($sql, $tables, $route);
    }

    private function queryMixed($sql, array $tables, array $route)
    {
        $core = $this->driver(DomainMap::CORE);
        $comm = $this->driver(DomainMap::COMMERCE);

        if ($this->canQualifyMysql($core, $comm)) {
            $rewritten = $this->qualifyMysql($sql, $tables);
            $result    = $core->query($rewritten);
            $this->foundRows = $core->lastFoundRows();
            return $result;
        }

        if (empty($this->config['split']['allow_cross_engine'])) {
            return QueryResult::fail('Hamta DB Engine: mixed core/commerce query needs same MySQL host or cross-engine mode');
        }

        return $this->brokerJoin($sql, $core, $comm);
    }

    private function canQualifyMysql(DriverInterface $core, DriverInterface $comm)
    {
        if ($core->engine() !== 'mysql' || $comm->engine() !== 'mysql') {
            return false;
        }
        $a = $this->config['primary'];
        $b = $this->config['domains']['commerce'];
        return strtolower((string) $a['host']) === strtolower((string) $b['host'])
            && (int) $a['port'] === (int) $b['port'];
    }

    private function qualifyMysql($sql, array $tables)
    {
        $coreDb = $this->config['primary']['database'];
        $commDb = $this->config['domains']['commerce']['database'];
        foreach ($tables as $table) {
            $db = CommerceCatalog::isCommerceTable($table) ? $commDb : $coreDb;
            $quoted = '`' . $db . '`.`' . $table . '`';
            $sql = preg_replace('/(?<![\.`])`?' . preg_quote($table, '/') . '`?(?![\.`])/i', $quoted, $sql);
        }
        return $sql;
    }

    private function brokerJoin($sql, DriverInterface $core, DriverInterface $comm)
    {
        if (!preg_match('/^\s*SELECT\s/i', $sql)) {
            return QueryResult::fail('Hamta DB Engine: cross-engine writes must target one domain');
        }
        // Fallback: run on commerce if every non-core table is commerce and posts stay readable via PHP.
        // Two-step: fetch commerce side first when lookup tables dominate product queries.
        $tables = TableParser::tables($sql);
        $commerceOnly = $sql;
        foreach ($tables as $table) {
            if ($this->map->domainForTable($table) === DomainMap::CORE) {
                $commerceOnly = null;
                break;
            }
        }
        if ($commerceOnly !== null) {
            $result = $comm->query($sql);
            $this->foundRows = $comm->lastFoundRows();
            return $result;
        }

        $coreResult = $core->query($sql);
        if ($coreResult->ok && $coreResult->rows) {
            $this->foundRows = $core->lastFoundRows();
            return $coreResult;
        }

        return QueryResult::fail('Hamta DB Engine: mixed query could not be executed across engines');
    }

    public function pingAll()
    {
        $out = array(
            'core' => $this->driver(DomainMap::CORE)->ping(),
        );
        if ($this->map->commerceEnabled()) {
            $out['commerce'] = $this->driver(DomainMap::COMMERCE)->ping();
        }
        return $out;
    }
}
