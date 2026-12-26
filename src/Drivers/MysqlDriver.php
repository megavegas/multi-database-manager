<?php
/**
 * درایور MySQL / MariaDB با mysqli.
 *
 * @package HamtaDbEngine
 */

namespace HamtaDbEngine\Drivers;

use HamtaDbEngine\QueryResult;

final class MysqlDriver extends AbstractSqlDriver
{
    /** @var \mysqli|null */
    private $dbh;

    public function engine()
    {
        return 'mysql';
    }

    public function connect()
    {
        if ($this->dbh instanceof \mysqli) {
            return true;
        }
        if (!extension_loaded('mysqli')) {
            $this->lastError = 'mysqli extension missing';
            return false;
        }

        mysqli_report(MYSQLI_REPORT_OFF);
        $host = (string) $this->cfg('host', '127.0.0.1');
        $port = (int) $this->cfg('port', 3306);
        $sock = null;
        if (strpos($host, ':/') !== false) {
            $parts = explode(':', $host, 2);
            $host  = $parts[0];
            $sock  = $parts[1];
        } elseif (preg_match('/^(.+):(\d+)$/', $host, $m)) {
            $host = $m[1];
            $port = (int) $m[2];
        }

        $dbh = mysqli_init();
        $ok  = @mysqli_real_connect(
            $dbh,
            $host,
            (string) $this->cfg('username'),
            (string) $this->cfg('password'),
            (string) $this->cfg('database'),
            $port ? $port : null,
            $sock
        );
        if (!$ok || $dbh->connect_errno) {
            $this->lastError = $dbh ? $dbh->connect_error : 'connect failed';
            $this->dbh       = null;
            return false;
        }

        $charset = (string) $this->cfg('charset', 'utf8mb4');
        $dbh->set_charset($charset);
        $this->dbh = $dbh;
        return true;
    }

    public function disconnect()
    {
        if ($this->dbh instanceof \mysqli) {
            $this->dbh->close();
        }
        $this->dbh = null;
    }

    public function ping()
    {
        return $this->dbh instanceof \mysqli && $this->dbh->ping();
    }

    public function query($sql)
    {
        if ($this->isFoundRowsQuery($sql)) {
            return $this->foundRowsResult();
        }
        if (!$this->connect()) {
            return QueryResult::fail($this->lastError);
        }

        $calc = $this->wantsCalcFoundRows($sql);
        $res  = $this->dbh->query($sql);
        if ($res === false) {
            return QueryResult::fail($this->dbh->error);
        }

        $out = new QueryResult();
        if ($res instanceof \mysqli_result) {
            $rows = array();
            $cols = array();
            while ($row = $res->fetch_object()) {
                if (!$cols) {
                    $cols = array_keys(get_object_vars($row));
                }
                $rows[] = $row;
            }
            $res->free();
            $out->rows    = $rows;
            $out->columns = $cols;
            $out->affected = count($rows);
            if ($calc) {
                $cnt = $this->dbh->query('SELECT FOUND_ROWS()');
                if ($cnt instanceof \mysqli_result) {
                    $fr = $cnt->fetch_row();
                    $this->foundRows = isset($fr[0]) ? (int) $fr[0] : count($rows);
                    $cnt->free();
                }
            } else {
                $this->foundRows = count($rows);
            }
            $out->foundRows = $this->foundRows;
            return $out;
        }

        $out->affected = (int) $this->dbh->affected_rows;
        $out->insertId = (int) $this->dbh->insert_id;
        return $out;
    }

    public function escape($value)
    {
        if (!$this->connect()) {
            return addslashes((string) $value);
        }
        return $this->dbh->real_escape_string((string) $value);
    }

    public function serverInfo()
    {
        if (!$this->connect()) {
            return '';
        }
        return (string) $this->dbh->server_info;
    }

    public function listTables()
    {
        $r = $this->query('SHOW TABLES');
        $out = array();
        foreach ($r->rows as $row) {
            $vars = array_values(get_object_vars($row));
            if (isset($vars[0])) {
                $out[] = (string) $vars[0];
            }
        }
        return $out;
    }

    public function describeTable($table)
    {
        $table = str_replace('`', '', $table);
        $r     = $this->query('SHOW COLUMNS FROM `' . $table . '`');
        $cols  = array();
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
        return $this->dbh;
    }

    public function showCreateTable($table)
    {
        $table = str_replace('`', '', $table);
        $r     = $this->query('SHOW CREATE TABLE `' . $table . '`');
        if (!$r->rows) {
            return '';
        }
        $row = $r->rows[0];
        if (isset($row->{'Create Table'})) {
            return (string) $row->{'Create Table'};
        }
        $vars = array_values(get_object_vars($row));
        return isset($vars[1]) ? (string) $vars[1] : '';
    }
}
