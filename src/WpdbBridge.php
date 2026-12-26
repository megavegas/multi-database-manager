<?php
/**
 * جایگزین wpdb — همهٔ کوئری‌های وردپرس از اینجا رد می‌شوند.
 *
 * @package HamtaDbEngine
 */

namespace HamtaDbEngine;

class WpdbBridge extends \wpdb
{
    /** @var Engine */
    private $engine;

    /** @var bool */
    private $nativeMysql = false;

    public function __construct($dbuser, $dbpassword, $dbname, $dbhost)
    {
        $this->engine = Engine::instance();
        parent::__construct($dbuser, $dbpassword, $dbname, $dbhost);
    }

    public function db_connect($allow_bail = true)
    {
        $driver = $this->engine->driver(DomainMap::CORE);
        if (!$driver->connect()) {
            $this->ready = false;
            if ($allow_bail) {
                $this->bail('Error establishing a database connection', 'db_connect_fail');
            }
            return false;
        }

        $this->nativeMysql = $driver->engine() === 'mysql';
        if ($this->nativeMysql) {
            $this->dbh      = $driver->nativeHandle();
            $this->is_mysql = true;
        } else {
            $this->dbh      = (object) array('hamta' => $driver->engine());
            $this->is_mysql = false;
        }

        $this->has_connected = true;
        $this->ready         = true;
        return true;
    }

    public function set_charset($dbh, $charset = null, $collate = null)
    {
        if ($this->nativeMysql && $dbh instanceof \mysqli) {
            parent::set_charset($dbh, $charset, $collate);
        }
    }

    public function check_connection($allow_bail = true)
    {
        $ok = $this->engine->driver(DomainMap::CORE)->ping();
        if ($ok) {
            return true;
        }
        $this->ready = false;
        return $this->db_connect($allow_bail);
    }

    public function _real_escape($data)
    {
        if (!is_scalar($data)) {
            return '';
        }
        if ($this->nativeMysql && $this->dbh instanceof \mysqli) {
            return parent::_real_escape($data);
        }
        $escaped = $this->engine->driver(DomainMap::CORE)->escape((string) $data);
        return $this->add_placeholder_escape($escaped);
    }

    public function query($query)
    {
        if (!$this->ready) {
            $this->check_current_query = true;
            return false;
        }

        $query = apply_filters('query', $query);
        if (!$query) {
            $this->insert_id = 0;
            return false;
        }

        $this->flush_hamta();
        $this->func_call           = '$db->query("' . $query . '")';
        $this->last_query          = $query;
        $this->check_current_query = true;

        if (defined('SAVEQUERIES') && SAVEQUERIES) {
            $this->timer_start();
        }

        $result = $this->engine->query($query);
        $this->num_queries++;

        if (defined('SAVEQUERIES') && SAVEQUERIES) {
            $this->log_query($query, $this->timer_stop(), $this->get_caller(), $this->time_start, array());
        }

        $this->last_error    = $result->error;
        $this->last_result   = $result->rows;
        $this->num_rows      = count($result->rows);
        $this->rows_affected = $result->affected;
        if (preg_match('/^\s*(INSERT|REPLACE)\s/i', $query)) {
            $this->insert_id = $result->insertId;
        }

        if (!$result->ok) {
            $this->insert_id = 0;
            $this->print_error();
            return false;
        }

        if (preg_match('/^\s*(CREATE|ALTER|TRUNCATE|DROP)\s/i', $query)) {
            return true;
        }
        if (preg_match('/^\s*(INSERT|DELETE|UPDATE|REPLACE)\s/i', $query)) {
            return $this->rows_affected;
        }
        return $this->num_rows;
    }

    public function db_server_info()
    {
        if ($this->nativeMysql && $this->dbh instanceof \mysqli) {
            return parent::db_server_info();
        }
        return $this->engine->driver(DomainMap::CORE)->serverInfo();
    }

    public function has_cap($db_cap)
    {
        if ($this->nativeMysql) {
            return parent::has_cap($db_cap);
        }
        return true;
    }

    public function close()
    {
        $this->engine->driver(DomainMap::CORE)->disconnect();
        $cfg = $this->engine->config();
        if (!empty($cfg['domains']['commerce']['enabled'])) {
            $this->engine->driver(DomainMap::COMMERCE)->disconnect();
        }
        $this->dbh           = null;
        $this->ready         = false;
        $this->has_connected = false;
        return true;
    }

    protected function load_col_info()
    {
        if ($this->col_info || !$this->last_result) {
            return;
        }
        $this->col_info = array();
        $vars           = get_object_vars($this->last_result[0]);
        $i              = 0;
        foreach ($vars as $name => $unused) {
            $col                = new \stdClass();
            $col->name          = $name;
            $this->col_info[$i] = $col;
            $i++;
        }
    }

    public function print_error($str = '')
    {
        if (!$str) {
            $str = $this->last_error;
        }
        if ($str === '') {
            return false;
        }
        return parent::print_error($str);
    }

    private function flush_hamta()
    {
        $this->last_result   = array();
        $this->col_info      = null;
        $this->last_query    = null;
        $this->rows_affected = 0;
        $this->num_rows      = 0;
        $this->last_error    = '';
        if ($this->result instanceof \mysqli_result) {
            mysqli_free_result($this->result);
        }
        $this->result = null;
    }
}
