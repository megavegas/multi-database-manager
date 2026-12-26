<?php
/**
 * درایور PDO برای PostgreSQL، SQLite و SQL Server.
 *
 * @package HamtaDbEngine
 */

namespace HamtaDbEngine\Drivers;

use HamtaDbEngine\QueryResult;
use HamtaDbEngine\TableParser;

final class PdoDriver extends AbstractSqlDriver
{
    /** @var string */
    private $engineName;

    /** @var \PDO|null */
    private $pdo;

    public function __construct($engine, array $config)
    {
        parent::__construct($config);
        $this->engineName = strtolower((string) $engine);
    }

    public function engine()
    {
        return $this->engineName;
    }

    public function connect()
    {
        if ($this->pdo instanceof \PDO) {
            return true;
        }
        if (!extension_loaded('pdo')) {
            $this->lastError = 'pdo missing';
            return false;
        }

        try {
            $this->pdo = new \PDO($this->dsn(), $this->user(), $this->pass(), array(
                \PDO::ATTR_ERRMODE            => \PDO::ERRMODE_EXCEPTION,
                \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
                \PDO::ATTR_STRINGIFY_FETCHES  => true,
            ));
            if ($this->engineName === 'sqlite') {
                $this->pdo->exec('PRAGMA foreign_keys = ON');
                $this->pdo->exec('PRAGMA journal_mode = WAL');
            }
            return true;
        } catch (\Exception $e) {
            $this->lastError = $e->getMessage();
            $this->pdo       = null;
            return false;
        }
    }

    public function disconnect()
    {
        $this->pdo = null;
    }

    public function ping()
    {
        if (!$this->connect()) {
            return false;
        }
        try {
            $this->pdo->query('SELECT 1');
            return true;
        } catch (\Exception $e) {
            $this->pdo = null;
            return $this->connect();
        }
    }

    public function query($sql)
    {
        $sql = trim((string) $sql);
        if ($this->isFoundRowsQuery($sql)) {
            return $this->foundRowsResult();
        }

        $show = $this->interceptShow($sql);
        if ($show instanceof QueryResult) {
            return $show;
        }

        if (!$this->connect()) {
            return QueryResult::fail($this->lastError);
        }

        $calc = $this->wantsCalcFoundRows($sql);
        $translated = $this->translator->translate($sql, $this->engineName);

        if ($this->hasUpsertMarker($translated) || preg_match('/^\s*REPLACE\s+/i', $sql)) {
            return $this->runUpsert($sql, $translated, $calc);
        }

        try {
            return $this->executeTranslated($translated, $calc, $sql);
        } catch (\Exception $e) {
            return QueryResult::fail($e->getMessage());
        }
    }

    public function escape($value)
    {
        $value = (string) $value;
        if (!$this->connect()) {
            return addslashes($value);
        }
        $quoted = $this->pdo->quote($value);
        if ($quoted === false) {
            return addslashes($value);
        }
        if (strlen($quoted) >= 2 && $quoted[0] === "'") {
            return substr($quoted, 1, -1);
        }
        return addslashes($value);
    }

    public function serverInfo()
    {
        if (!$this->connect()) {
            return '8.0.0-hamta';
        }
        try {
            return (string) $this->pdo->getAttribute(\PDO::ATTR_SERVER_VERSION);
        } catch (\Exception $e) {
            return '8.0.0-hamta';
        }
    }

    public function listTables()
    {
        if (!$this->connect()) {
            return array();
        }
        try {
            if ($this->engineName === 'sqlite') {
                $stmt = $this->pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%' ORDER BY name");
            } elseif ($this->engineName === 'pgsql') {
                $schema = $this->cfg('schema', 'public');
                $stmt   = $this->pdo->prepare('SELECT tablename FROM pg_catalog.pg_tables WHERE schemaname = ? ORDER BY tablename');
                $stmt->execute(array($schema));
            } else {
                $stmt = $this->pdo->query("SELECT TABLE_NAME FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_TYPE='BASE TABLE' ORDER BY TABLE_NAME");
            }
            $out = array();
            foreach ($stmt->fetchAll() as $row) {
                $vals  = array_values($row);
                $out[] = (string) $vals[0];
            }
            return $out;
        } catch (\Exception $e) {
            return array();
        }
    }

    public function describeTable($table)
    {
        $table = TableParser::normalizeIdent($table);
        if (!$this->connect()) {
            return array();
        }
        try {
            if ($this->engineName === 'sqlite') {
                $stmt = $this->pdo->query('PRAGMA table_info(' . $this->quoteIdent($table) . ')');
                $cols = array();
                foreach ($stmt->fetchAll() as $row) {
                    $cols[] = array(
                        'name'    => $row['name'],
                        'type'    => $row['type'],
                        'null'    => empty($row['notnull']) ? 'YES' : 'NO',
                        'key'     => !empty($row['pk']) ? 'PRI' : '',
                        'default' => $row['dflt_value'],
                        'extra'   => !empty($row['pk']) ? 'auto_increment' : '',
                    );
                }
                return $cols;
            }

            $sql = 'SELECT COLUMN_NAME, DATA_TYPE, IS_NULLABLE, COLUMN_DEFAULT FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_NAME = ?';
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute(array($table));
            $cols = array();
            foreach ($stmt->fetchAll() as $row) {
                $cols[] = array(
                    'name'    => $row['COLUMN_NAME'],
                    'type'    => $row['DATA_TYPE'],
                    'null'    => $row['IS_NULLABLE'],
                    'key'     => '',
                    'default' => $row['COLUMN_DEFAULT'],
                    'extra'   => '',
                );
            }
            return $cols;
        } catch (\Exception $e) {
            return array();
        }
    }

    public function nativeHandle()
    {
        $this->connect();
        return $this->pdo;
    }

    private function dsn()
    {
        $db   = (string) $this->cfg('database');
        $host = (string) $this->cfg('host', '127.0.0.1');
        $port = (int) $this->cfg('port');

        if ($this->engineName === 'sqlite') {
            if ($db === '') {
                $db = ':memory:';
            }
            return 'sqlite:' . $db;
        }
        if ($this->engineName === 'pgsql') {
            $port = $port ? $port : 5432;
            return 'pgsql:host=' . $host . ';port=' . $port . ';dbname=' . $db;
        }
        $port = $port ? $port : 1433;
        return 'sqlsrv:Server=' . $host . ',' . $port . ';Database=' . $db;
    }

    private function user()
    {
        return $this->engineName === 'sqlite' ? null : (string) $this->cfg('username');
    }

    private function pass()
    {
        return $this->engineName === 'sqlite' ? null : (string) $this->cfg('password');
    }

    private function quoteIdent($name)
    {
        $name = TableParser::normalizeIdent($name);
        if ($this->engineName === 'sqlsrv') {
            return '[' . str_replace(']', ']]', $name) . ']';
        }
        return '"' . str_replace('"', '""', $name) . '"';
    }

    private function interceptShow($sql)
    {
        if (preg_match('/^\s*SHOW\s+TABLES(?:\s+LIKE\s+\'([^\']+)\')?/i', $sql, $m)) {
            $tables = $this->listTables();
            if (!empty($m[1])) {
                $like = str_replace(array('%', '_'), array('.*', '.'), preg_quote($m[1], '/'));
                $like = str_replace(array('\\%', '\\_'), array('%', '_'), $like);
                $tables = array_values(array_filter($tables, static function ($t) use ($m) {
                    $pat = '/^' . str_replace(array('%', '_'), array('.*', '.'), preg_quote($m[1], '/')) . '$/i';
                    $pat = str_replace(array('\\%', '\\_'), array('%', '_'), $pat);
                    return (bool) preg_match($pat, $t);
                }));
            }
            $r = new QueryResult();
            foreach ($tables as $t) {
                $obj = new \stdClass();
                $obj->Tables_in_db = $t;
                $r->rows[] = $obj;
            }
            $r->columns = array('Tables_in_db');
            $r->affected = count($r->rows);
            return $r;
        }

        if (preg_match('/^\s*(?:SHOW\s+(?:FULL\s+)?COLUMNS\s+FROM|DESCRIBE|DESC)\s+`?([A-Za-z0-9_]+)`?/i', $sql, $m)) {
            $r = new QueryResult();
            foreach ($this->describeTable($m[1]) as $col) {
                $obj          = new \stdClass();
                $obj->Field   = $col['name'];
                $obj->Type    = $col['type'];
                $obj->Null    = $col['null'];
                $obj->Key     = $col['key'];
                $obj->Default = $col['default'];
                $obj->Extra   = $col['extra'];
                $r->rows[]    = $obj;
            }
            $r->columns  = array('Field', 'Type', 'Null', 'Key', 'Default', 'Extra');
            $r->affected = count($r->rows);
            return $r;
        }

        if (preg_match('/^\s*SHOW\s+(?:INDEX|INDEXES|KEYS)\s+FROM\s+`?([A-Za-z0-9_]+)`?/i', $sql, $m)) {
            return $this->showIndex($m[1]);
        }

        if (preg_match('/^\s*SHOW\s+CREATE\s+TABLE\s+`?([A-Za-z0-9_]+)`?/i', $sql, $m)) {
            $r   = new QueryResult();
            $obj = new \stdClass();
            $obj->Table = $m[1];
            $obj->{'Create Table'} = $this->fakeCreate($m[1]);
            $r->rows = array($obj);
            return $r;
        }

        if (preg_match('/^\s*SET\s+/i', $sql) || preg_match('/^\s*USE\s+/i', $sql)) {
            return new QueryResult();
        }

        return null;
    }

    private function showIndex($table)
    {
        $r = new QueryResult();
        foreach ($this->describeTable($table) as $col) {
            if ($col['key'] !== 'PRI' && $col['key'] !== 'UNI') {
                continue;
            }
            $obj               = new \stdClass();
            $obj->Table        = $table;
            $obj->Non_unique   = $col['key'] === 'PRI' ? 0 : 0;
            $obj->Key_name     = $col['key'] === 'PRI' ? 'PRIMARY' : $col['name'];
            $obj->Seq_in_index = 1;
            $obj->Column_name  = $col['name'];
            $r->rows[]         = $obj;
        }
        return $r;
    }

    private function fakeCreate($table)
    {
        $parts = array();
        foreach ($this->describeTable($table) as $col) {
            $parts[] = '`' . $col['name'] . '` ' . $col['type'];
        }
        return 'CREATE TABLE `' . $table . '` (' . implode(', ', $parts) . ')';
    }

    private function executeTranslated($translated, $calc, $original)
    {
        $stmt = $this->pdo->query($translated);
        $out  = new QueryResult();
        if ($stmt && preg_match('/^\s*(SELECT|SHOW|DESCRIBE|DESC|PRAGMA|WITH)\b/i', $original)) {
            $assoc = $stmt->fetchAll();
            list($rows, $cols) = $this->rowsFromAssoc($assoc ? $assoc : array());
            $out->rows     = $rows;
            $out->columns  = $cols;
            $out->affected = count($rows);
            if ($calc) {
                $this->foundRows = $this->countWithoutLimit($original);
            } else {
                $this->foundRows = count($rows);
            }
            $out->foundRows = $this->foundRows;
            return $out;
        }

        $out->affected = $stmt ? (int) $stmt->rowCount() : 0;
        $out->insertId = (int) $this->pdo->lastInsertId();
        if ($this->engineName === 'pgsql' && $out->insertId === 0 && preg_match('/^\s*INSERT\s+/i', $original)) {
            try {
                $out->insertId = (int) $this->pdo->lastInsertId('id');
            } catch (\Exception $e) {
                $out->insertId = 0;
            }
        }
        return $out;
    }

    private function countWithoutLimit($sql)
    {
        $inner = preg_replace('/\sLIMIT\s+\d+(\s*,\s*\d+|\s+OFFSET\s+\d+)?\s*$/i', '', $sql);
        $inner = preg_replace('/\bSQL_CALC_FOUND_ROWS\b/i', '', $inner);
        $countSql = 'SELECT COUNT(*) AS hamta_cnt FROM (' . $inner . ') hamta_cnt_wrap';
        try {
            $translated = $this->translator->translate($countSql, $this->engineName);
            $stmt = $this->pdo->query($translated);
            $row  = $stmt ? $stmt->fetch() : null;
            return $row ? (int) array_values($row)[0] : 0;
        } catch (\Exception $e) {
            return 0;
        }
    }

    private function runUpsert($original, $translated, $calc)
    {
        try {
            if (preg_match('/^\s*INSERT\s+IGNORE\s+/i', $original) && $this->engineName === 'pgsql') {
                $translated = preg_replace('/___HAMTA_UPSERT___.*$/i', '', $translated);
                if (!preg_match('/ON\s+CONFLICT/i', $translated)) {
                    $translated .= ' ON CONFLICT DO NOTHING';
                }
            } elseif ($this->hasUpsertMarker($translated)) {
                $translated = $this->rewriteUpsertWithPk($translated, TableParser::firstTable($original));
            } elseif (preg_match('/^\s*REPLACE\s+/i', $original) && $this->engineName !== 'sqlite') {
                $translated = $this->rewriteReplace($original);
            }
            return $this->executeTranslated($translated, $calc, $original);
        } catch (\Exception $e) {
            return QueryResult::fail($e->getMessage());
        }
    }

    private function rewriteUpsert($sql)
    {
        if (!preg_match('/^(.*)___HAMTA_UPSERT___(.*)$/is', $sql, $m)) {
            return $sql;
        }
        $insert = trim($m[1]);
        $update = trim($m[2]);
        $update = preg_replace('/VALUES\s*\(\s*`?([A-Za-z0-9_]+)`?\s*\)/i', 'EXCLUDED.$1', $update);
        $update = preg_replace('/`([^`]+)`/', $this->engineName === 'sqlsrv' ? '[$1]' : '"$1"', $update);

        if ($this->engineName === 'pgsql' || $this->engineName === 'sqlite') {
            return $insert . ' ON CONFLICT DO UPDATE SET ' . $update;
        }
        return $insert;
    }

    private function rewriteReplace($original)
    {
        $sql = preg_replace('/^\s*REPLACE\s+INTO\s+/i', 'INSERT INTO ', $original);
        return $this->translator->translate($sql, $this->engineName);
    }

    private function hasUpsertMarker($sql)
    {
        return strpos((string) $sql, '___HAMTA_UPSERT___') !== false;
    }

    private function primaryKeyColumns($table)
    {
        $cols = array();
        foreach ($this->describeTable($table) as $col) {
            if ($col['key'] === 'PRI') {
                $cols[] = $col['name'];
            }
        }
        if (!$cols && $this->engineName === 'pgsql' && $this->pdo) {
            try {
                $stmt = $this->pdo->prepare(
                    "SELECT a.attname FROM pg_index i
                     JOIN pg_attribute a ON a.attrelid = i.indrelid AND a.attnum = ANY(i.indkey)
                     WHERE i.indrelid = ?::regclass AND i.indisprimary"
                );
                $stmt->execute(array($table));
                foreach ($stmt->fetchAll() as $row) {
                    $cols[] = $row['attname'];
                }
            } catch (\Exception $e) {
                $cols = array();
            }
        }
        return $cols;
    }

    public function rewriteUpsertWithPk($sql, $table)
    {
        $sql = $this->rewriteUpsert($sql);
        if ($this->engineName !== 'pgsql' && $this->engineName !== 'sqlite') {
            return $sql;
        }
        if (preg_match('/ON CONFLICT DO UPDATE/i', $sql) && !preg_match('/ON CONFLICT\s*\(/i', $sql)) {
            $pk = $this->primaryKeyColumns($table);
            if ($pk) {
                $quoted = array();
                foreach ($pk as $col) {
                    $quoted[] = $this->quoteIdent($col);
                }
                $sql = preg_replace('/ON CONFLICT DO UPDATE/i', 'ON CONFLICT (' . implode(', ', $quoted) . ') DO UPDATE', $sql, 1);
            }
        }
        return $sql;
    }
}
