<?php
/**
 * انتقال جدول بین موتور/دامنه با دسته و امکان dry-run.
 *
 * @package HamtaDbEngine
 */

namespace HamtaDbEngine\Migrate;

use HamtaDbEngine\DomainMap;
use HamtaDbEngine\Drivers\MysqlDriver;
use HamtaDbEngine\Engine;
use HamtaDbEngine\QueryResult;
use HamtaDbEngine\Woo\CommerceCatalog;

final class Migrator
{
    /** @var Engine */
    private $engine;

    public function __construct(Engine $engine)
    {
        $this->engine = $engine;
    }

    public function commerceTablesOnCore()
    {
        $tables = $this->engine->driver(DomainMap::CORE)->listTables();
        $out    = array();
        foreach ($tables as $table) {
            if (CommerceCatalog::isCommerceTable($table)) {
                $out[] = $table;
            }
        }
        return $out;
    }

    public function copyTable($table, $fromDomain, $toDomain, $batch = 200, $dry = false)
    {
        $src = $this->engine->driver($fromDomain);
        $dst = $this->engine->driver($toDomain);
        $report = array(
            'table'   => $table,
            'rows'    => 0,
            'dry'     => (bool) $dry,
            'created' => false,
            'error'   => '',
        );

        if (!$src->tableExists($table)) {
            $report['error'] = 'source table missing';
            return $report;
        }

        if (!$dry && !$dst->tableExists($table)) {
            $created = $this->createOnTarget($table, $src, $dst);
            if (!$created) {
                $report['error'] = 'create table failed';
                return $report;
            }
            $report['created'] = true;
        }

        $offset = 0;
        $batch  = max(20, (int) $batch);
        while (true) {
            $select = $src->query('SELECT * FROM `' . $table . '` LIMIT ' . $offset . ', ' . $batch);
            if (!$select->ok) {
                $report['error'] = $select->error;
                return $report;
            }
            if (!$select->rows) {
                break;
            }
            if (!$dry) {
                foreach ($select->rows as $row) {
                    $ins = $this->insertRow($dst, $table, $row);
                    if (!$ins->ok) {
                        $report['error'] = $ins->error;
                        return $report;
                    }
                }
            }
            $report['rows'] += count($select->rows);
            if (count($select->rows) < $batch) {
                break;
            }
            $offset += $batch;
        }

        return $report;
    }

    public function copyCommerce($batch = 200, $dry = false)
    {
        $out = array();
        foreach ($this->commerceTablesOnCore() as $table) {
            $out[] = $this->copyTable($table, DomainMap::CORE, DomainMap::COMMERCE, $batch, $dry);
        }
        return $out;
    }

    public function copyAllCoreToPrimary($targetDriver, $batch = 200, $dry = false)
    {
        $src = $this->engine->driver(DomainMap::CORE);
        $out = array();
        foreach ($src->listTables() as $table) {
            $report = array(
                'table' => $table,
                'rows'  => 0,
                'dry'   => (bool) $dry,
                'error' => '',
            );
            if (!$dry && !$targetDriver->tableExists($table)) {
                if (!$this->createOnTarget($table, $src, $targetDriver)) {
                    $report['error'] = 'create failed';
                    $out[] = $report;
                    continue;
                }
            }
            $offset = 0;
            while (true) {
                $select = $src->query('SELECT * FROM `' . $table . '` LIMIT ' . $offset . ', ' . (int) $batch);
                if (!$select->ok) {
                    $report['error'] = $select->error;
                    break;
                }
                if (!$select->rows) {
                    break;
                }
                if (!$dry) {
                    foreach ($select->rows as $row) {
                        $ins = $this->insertRow($targetDriver, $table, $row);
                        if (!$ins->ok) {
                            $report['error'] = $ins->error;
                            break 2;
                        }
                    }
                }
                $report['rows'] += count($select->rows);
                if (count($select->rows) < $batch) {
                    break;
                }
                $offset += $batch;
            }
            $out[] = $report;
        }
        return $out;
    }

    private function createOnTarget($table, $src, $dst)
    {
        if ($src instanceof MysqlDriver) {
            $create = $src->showCreateTable($table);
            if ($create === '') {
                return false;
            }
            $mapped = SchemaMapper::createSql($create, $dst->engine());
            if ($dst->engine() === 'mongo') {
                $r = $dst->query('CREATE TABLE `' . $table . '` (ID bigint)');
                return $r->ok;
            }
            $r = $dst->query($mapped);
            return $r->ok;
        }

        $cols = $src->describeTable($table);
        if (!$cols) {
            return false;
        }
        $parts = array();
        foreach ($cols as $col) {
            $parts[] = '`' . $col['name'] . '` TEXT';
        }
        $sql = 'CREATE TABLE `' . $table . '` (' . implode(', ', $parts) . ')';
        $r   = $dst->query($sql);
        return $r->ok;
    }

    private function insertRow($driver, $table, $row)
    {
        $vars = get_object_vars($row);
        $cols = array();
        $vals = array();
        foreach ($vars as $k => $v) {
            $cols[] = '`' . $k . '`';
            if ($v === null) {
                $vals[] = 'NULL';
            } else {
                $vals[] = "'" . $driver->escape((string) $v) . "'";
            }
        }
        $sql = 'INSERT INTO `' . $table . '` (' . implode(',', $cols) . ') VALUES (' . implode(',', $vals) . ')';
        $r   = $driver->query($sql);
        if (!$r instanceof QueryResult) {
            return QueryResult::fail('insert failed');
        }
        return $r;
    }
}
