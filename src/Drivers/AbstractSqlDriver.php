<?php
/**
 * رفتار مشترک درایورهای SQL.
 *
 * @package HamtaDbEngine
 */

namespace HamtaDbEngine\Drivers;

use HamtaDbEngine\QueryResult;
use HamtaDbEngine\SqlTranslator;
use HamtaDbEngine\TableParser;

abstract class AbstractSqlDriver implements DriverInterface
{
    /** @var array */
    protected $config;

    /** @var SqlTranslator */
    protected $translator;

    /** @var int */
    protected $foundRows = 0;

    /** @var string */
    protected $lastError = '';

    public function __construct(array $config)
    {
        $this->config     = $config;
        $this->translator = new SqlTranslator();
    }

    public function lastFoundRows()
    {
        return (int) $this->foundRows;
    }

    public function tableExists($table)
    {
        $table = TableParser::normalizeIdent($table);
        foreach ($this->listTables() as $name) {
            if (strcasecmp($name, $table) === 0) {
                return true;
            }
        }
        return false;
    }

    protected function cfg($key, $default = '')
    {
        return isset($this->config[$key]) ? $this->config[$key] : $default;
    }

    protected function wantsCalcFoundRows($sql)
    {
        return (bool) preg_match('/\bSQL_CALC_FOUND_ROWS\b/i', $sql);
    }

    protected function isFoundRowsQuery($sql)
    {
        return (bool) preg_match('/^\s*SELECT\s+FOUND_ROWS\s*\(\s*\)\s*;?\s*$/i', $sql);
    }

    protected function foundRowsResult()
    {
        $r            = new QueryResult();
        $obj          = new \stdClass();
        $obj->{'FOUND_ROWS()'} = $this->foundRows;
        $r->rows      = array($obj);
        $r->columns   = array('FOUND_ROWS()');
        $r->foundRows = $this->foundRows;
        return $r;
    }

    protected function rowsFromAssoc(array $assocRows)
    {
        $out     = array();
        $columns = array();
        foreach ($assocRows as $i => $row) {
            $obj = new \stdClass();
            foreach ($row as $k => $v) {
                $obj->{$k} = $v;
                if ($i === 0) {
                    $columns[] = (string) $k;
                }
            }
            $out[] = $obj;
        }
        return array($out, $columns);
    }
}
