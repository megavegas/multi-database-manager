<?php
/**
 * درایور MongoDB — جدول وردپرس به کالکشن نگاشت می‌شود.
 *
 * @package HamtaDbEngine
 */

namespace HamtaDbEngine\Drivers;

use HamtaDbEngine\QueryResult;
use HamtaDbEngine\Sql\MongoSql;
use HamtaDbEngine\TableParser;

final class MongoDriver extends AbstractSqlDriver
{
    /** @var \MongoDB\Driver\Manager|null */
    private $manager;

    /** @var MongoSql|null */
    private $sql;

    public function engine()
    {
        return 'mongo';
    }

    public function connect()
    {
        if ($this->manager && $this->sql) {
            return true;
        }
        if (!class_exists('\\MongoDB\\Driver\\Manager')) {
            $this->lastError = 'mongodb extension missing';
            return false;
        }

        $host = (string) $this->cfg('host', '127.0.0.1');
        $port = (int) $this->cfg('port', 27017);
        $user = (string) $this->cfg('username');
        $pass = (string) $this->cfg('password');
        $db   = (string) $this->cfg('database');

        $uri = 'mongodb://';
        if ($user !== '') {
            $uri .= rawurlencode($user) . ':' . rawurlencode($pass) . '@';
        }
        $uri .= $host . ':' . ($port ? $port : 27017);

        try {
            $this->manager = new \MongoDB\Driver\Manager($uri);
            $this->sql     = new MongoSql($this->manager, $db !== '' ? $db : 'wordpress');
            $this->manager->executeCommand($db !== '' ? $db : 'wordpress', new \MongoDB\Driver\Command(array('ping' => 1)));
            return true;
        } catch (\Exception $e) {
            $this->lastError = $e->getMessage();
            $this->manager   = null;
            $this->sql       = null;
            return false;
        }
    }

    public function disconnect()
    {
        $this->manager = null;
        $this->sql     = null;
    }

    public function ping()
    {
        return $this->connect();
    }

    public function query($sql)
    {
        if (!$this->connect()) {
            return QueryResult::fail($this->lastError);
        }
        try {
            $result = $this->sql->execute($sql);
            $this->foundRows = $this->sql->lastFoundRows();
            return $result;
        } catch (\Exception $e) {
            return QueryResult::fail($e->getMessage());
        }
    }

    public function escape($value)
    {
        return addslashes((string) $value);
    }

    public function serverInfo()
    {
        return '8.0.0-hamta-mongo';
    }

    public function listTables()
    {
        if (!$this->connect()) {
            return array();
        }
        return $this->sql->listTables();
    }

    public function describeTable($table)
    {
        $r    = $this->query('DESCRIBE `' . TableParser::normalizeIdent($table) . '`');
        $cols = array();
        foreach ($r->rows as $row) {
            $cols[] = array(
                'name'    => isset($row->Field) ? $row->Field : '',
                'type'    => isset($row->Type) ? $row->Type : '',
                'null'    => isset($row->Null) ? $row->Null : '',
                'key'     => isset($row->Key) ? $row->Key : '',
                'default' => isset($row->Default) ? $row->Default : null,
                'extra'   => isset($row->Extra) ? $row->Extra : '',
            );
        }
        return $cols;
    }

    public function nativeHandle()
    {
        $this->connect();
        return $this->manager;
    }
}
