<?php
/**
 * اجرای زیرمجموعهٔ SQL وردپرس روی MongoDB.
 *
 * @package HamtaDbEngine
 */

namespace HamtaDbEngine\Sql;

use HamtaDbEngine\QueryResult;
use HamtaDbEngine\TableParser;

final class MongoSql
{
    /** @var \MongoDB\Driver\Manager */
    private $manager;

    /** @var string */
    private $db;

    /** @var int */
    private $foundRows = 0;

    /** @var int */
    private $insertId = 0;

    public function __construct($manager, $db)
    {
        $this->manager = $manager;
        $this->db      = (string) $db;
    }

    public function lastFoundRows()
    {
        return (int) $this->foundRows;
    }

    public function lastInsertId()
    {
        return (int) $this->insertId;
    }

    public function execute($sql)
    {
        $sql = trim((string) $sql);
        if (preg_match('/^\s*SELECT\s+FOUND_ROWS\s*\(\s*\)\s*;?\s*$/i', $sql)) {
            return $this->scalarResult('FOUND_ROWS()', $this->foundRows);
        }
        if (preg_match('/^\s*SET\s+/i', $sql) || preg_match('/^\s*USE\s+/i', $sql)) {
            return new QueryResult();
        }
        if (preg_match('/^\s*SHOW\s+TABLES/i', $sql)) {
            return $this->showTables($sql);
        }
        if (preg_match('/^\s*(?:SHOW\s+(?:FULL\s+)?COLUMNS\s+FROM|DESCRIBE|DESC)\s+`?([A-Za-z0-9_]+)`?/i', $sql, $m)) {
            return $this->showColumns($m[1]);
        }
        if (preg_match('/^\s*CREATE\s+TABLE/i', $sql)) {
            return $this->createTable($sql);
        }
        if (preg_match('/^\s*DROP\s+TABLE(?:\s+IF\s+EXISTS)?\s+`?([A-Za-z0-9_]+)`?/i', $sql, $m)) {
            return $this->dropTable($m[1]);
        }
        if (preg_match('/^\s*TRUNCATE\s+(?:TABLE\s+)?`?([A-Za-z0-9_]+)`?/i', $sql, $m)) {
            return $this->truncate($m[1]);
        }
        if (preg_match('/^\s*INSERT\s+/i', $sql)) {
            return $this->insert($sql);
        }
        if (preg_match('/^\s*REPLACE\s+/i', $sql)) {
            return $this->insert(preg_replace('/^\s*REPLACE\s+/i', 'INSERT ', $sql), true);
        }
        if (preg_match('/^\s*UPDATE\s+/i', $sql)) {
            return $this->update($sql);
        }
        if (preg_match('/^\s*DELETE\s+/i', $sql)) {
            return $this->delete($sql);
        }
        if (preg_match('/^\s*SELECT\s+/i', $sql)) {
            return $this->select($sql);
        }

        return QueryResult::fail('MongoDB: unsupported SQL');
    }

    public function listTables()
    {
        $cmd = new \MongoDB\Driver\Command(array('listCollections' => 1, 'nameOnly' => true));
        $cur = $this->manager->executeCommand($this->db, $cmd);
        $out = array();
        foreach ($cur as $doc) {
            if (isset($doc->name)) {
                $out[] = (string) $doc->name;
            }
        }
        sort($out);
        return $out;
    }

    private function ns($table)
    {
        return $this->db . '.' . TableParser::normalizeIdent($table);
    }

    private function showTables($sql)
    {
        $tables = $this->listTables();
        if (preg_match('/LIKE\s+\'([^\']+)\'/i', $sql, $m)) {
            $pat = '/^' . str_replace(array('%', '_'), array('.*', '.'), preg_quote($m[1], '/')) . '$/i';
            $pat = str_replace(array('\\%', '\\_'), array('%', '_'), $pat);
            $tables = array_values(array_filter($tables, static function ($t) use ($pat) {
                return (bool) preg_match($pat, $t);
            }));
        }
        $r = new QueryResult();
        foreach ($tables as $t) {
            $o = new \stdClass();
            $o->Tables_in_db = $t;
            $r->rows[] = $o;
        }
        return $r;
    }

    private function showColumns($table)
    {
        $docs = $this->find($table, array(), array(), 1, 0);
        $r    = new QueryResult();
        $keys = $docs ? array_keys($docs[0]) : array('ID');
        foreach ($keys as $key) {
            if ($key === '_id') {
                continue;
            }
            $o          = new \stdClass();
            $o->Field   = $key;
            $o->Type    = 'text';
            $o->Null    = 'YES';
            $o->Key     = ($key === 'ID' || $key === 'option_id' || $key === 'meta_id' || $key === 'umeta_id') ? 'PRI' : '';
            $o->Default = null;
            $o->Extra   = $o->Key === 'PRI' ? 'auto_increment' : '';
            $r->rows[]  = $o;
        }
        return $r;
    }

    private function createTable($sql)
    {
        if (!preg_match('/CREATE\s+TABLE\s+(?:IF\s+NOT\s+EXISTS\s+)?`?([A-Za-z0-9_]+)`?/i', $sql, $m)) {
            return QueryResult::fail('MongoDB: cannot parse CREATE TABLE');
        }
        $name = $m[1];
        if (!in_array($name, $this->listTables(), true)) {
            $cmd = new \MongoDB\Driver\Command(array('create' => $name));
            $this->manager->executeCommand($this->db, $cmd);
        }
        return new QueryResult();
    }

    private function dropTable($table)
    {
        try {
            $cmd = new \MongoDB\Driver\Command(array('drop' => TableParser::normalizeIdent($table)));
            $this->manager->executeCommand($this->db, $cmd);
        } catch (\Exception $e) {
            // ignore missing
        }
        return new QueryResult();
    }

    private function truncate($table)
    {
        $bulk = new \MongoDB\Driver\BulkWrite();
        $bulk->delete(array());
        $this->manager->executeBulkWrite($this->ns($table), $bulk);
        return new QueryResult();
    }

    private function insert($sql, $replace = false)
    {
        if (!preg_match('/INSERT(?:\s+IGNORE)?\s+INTO\s+`?([A-Za-z0-9_]+)`?\s*(?:\((.*?)\))?\s*VALUES\s*(.+)$/is', $sql, $m)) {
            return QueryResult::fail('MongoDB: cannot parse INSERT');
        }
        $table = $m[1];
        $cols  = array();
        if (!empty($m[2])) {
            foreach (explode(',', $m[2]) as $c) {
                $cols[] = TableParser::normalizeIdent($c);
            }
        }
        $valuesSql = trim($m[3]);
        $valuesSql = preg_replace('/\s+ON\s+DUPLICATE\s+KEY\s+UPDATE\s+.*$/is', '', $valuesSql);
        $tuples    = $this->splitTuples($valuesSql);
        $affected  = 0;
        foreach ($tuples as $tuple) {
            $vals = $this->splitValues($tuple);
            $doc  = array();
            if ($cols) {
                foreach ($cols as $i => $col) {
                    $doc[$col] = isset($vals[$i]) ? $vals[$i] : null;
                }
            } else {
                foreach ($vals as $i => $v) {
                    $doc['c' . $i] = $v;
                }
            }
            $pk = $this->guessPk($doc);
            if ($pk && isset($doc[$pk])) {
                $this->insertId = is_numeric($doc[$pk]) ? (int) $doc[$pk] : $this->insertId;
            } else {
                $this->insertId = $this->nextId($table, $pk ? $pk : 'ID');
                $doc[$pk ? $pk : 'ID'] = $this->insertId;
            }
            if ($replace && $pk && isset($doc[$pk])) {
                $bulk = new \MongoDB\Driver\BulkWrite();
                $bulk->delete(array($pk => $doc[$pk]), array('limit' => 1));
                $this->manager->executeBulkWrite($this->ns($table), $bulk);
            }
            $bulk = new \MongoDB\Driver\BulkWrite();
            $bulk->insert($doc);
            $this->manager->executeBulkWrite($this->ns($table), $bulk);
            $affected++;
        }
        $r           = new QueryResult();
        $r->affected = $affected;
        $r->insertId = $this->insertId;
        return $r;
    }

    private function update($sql)
    {
        if (!preg_match('/UPDATE\s+`?([A-Za-z0-9_]+)`?\s+SET\s+(.+?)(?:\s+WHERE\s+(.+))?$/is', $sql, $m)) {
            return QueryResult::fail('MongoDB: cannot parse UPDATE');
        }
        $set = array();
        foreach ($this->splitCsv($m[2]) as $pair) {
            if (preg_match('/`?([A-Za-z0-9_]+)`?\s*=\s*(.+)$/s', trim($pair), $pm)) {
                $set[$pm[1]] = $this->literal(trim($pm[2]));
            }
        }
        $filter = $this->parseWhere(isset($m[3]) ? $m[3] : '');
        $bulk   = new \MongoDB\Driver\BulkWrite();
        $bulk->update($filter, array('$set' => $set), array('multi' => true));
        $wr = $this->manager->executeBulkWrite($this->ns($m[1]), $bulk);
        $r  = new QueryResult();
        $r->affected = $wr->getModifiedCount() + $wr->getUpsertedCount();
        return $r;
    }

    private function delete($sql)
    {
        if (!preg_match('/DELETE\s+FROM\s+`?([A-Za-z0-9_]+)`?(?:\s+WHERE\s+(.+))?$/is', $sql, $m)) {
            return QueryResult::fail('MongoDB: cannot parse DELETE');
        }
        $filter = $this->parseWhere(isset($m[2]) ? $m[2] : '');
        $bulk   = new \MongoDB\Driver\BulkWrite();
        $bulk->delete($filter);
        $wr = $this->manager->executeBulkWrite($this->ns($m[1]), $bulk);
        $r  = new QueryResult();
        $r->affected = $wr->getDeletedCount();
        return $r;
    }

    private function select($sql)
    {
        $calc = (bool) preg_match('/\bSQL_CALC_FOUND_ROWS\b/i', $sql);
        $sql  = preg_replace('/\bSQL_CALC_FOUND_ROWS\b/i', '', $sql);

        if (preg_match('/SELECT\s+COUNT\s*\(\s*\*?\s*\)\s+AS\s+`?([A-Za-z0-9_]+)`?\s+FROM\s+`?([A-Za-z0-9_]+)`?(?:\s+WHERE\s+(.+?))?(?:\s+LIMIT|\s*$)/is', $sql, $m)) {
            $filter = $this->parseWhere(isset($m[3]) ? $m[3] : '');
            $n      = $this->count($m[2], $filter);
            return $this->scalarResult($m[1], $n);
        }
        if (preg_match('/SELECT\s+COUNT\s*\(\s*\*?\s*\)\s+FROM\s+`?([A-Za-z0-9_]+)`?(?:\s+WHERE\s+(.+?))?(?:\s+LIMIT|\s*$)/is', $sql, $m)) {
            $filter = $this->parseWhere(isset($m[2]) ? $m[2] : '');
            $n      = $this->count($m[1], $filter);
            return $this->scalarResult('COUNT(*)', $n);
        }

        if (!preg_match('/SELECT\s+(.+?)\s+FROM\s+`?([A-Za-z0-9_]+)`?(?:\s+(?:AS\s+)?`?([A-Za-z0-9_]+)`?)?(?:\s+(INNER\s+|LEFT\s+)?JOIN\s+`?([A-Za-z0-9_]+)`?\s+(?:AS\s+)?`?([A-Za-z0-9_]+)?`?\s+ON\s+(.+?))?(?:\s+WHERE\s+(.+?))?(?:\s+ORDER\s+BY\s+(.+?))?(?:\s+LIMIT\s+(\d+)(?:\s*,\s*(\d+)|\s+OFFSET\s+(\d+))?)?\s*$/is', $sql, $m)) {
            return QueryResult::fail('MongoDB: cannot parse SELECT');
        }

        $fields = trim($m[1]);
        $table  = $m[2];
        $joinT  = isset($m[5]) ? $m[5] : '';
        $on     = isset($m[7]) ? $m[7] : '';
        $where  = isset($m[8]) ? $m[8] : '';
        $order  = isset($m[9]) ? $m[9] : '';
        $limit  = 0;
        $offset = 0;
        if (!empty($m[11])) {
            $offset = (int) $m[10];
            $limit  = (int) $m[11];
        } elseif (!empty($m[10])) {
            $limit = (int) $m[10];
            if (!empty($m[12])) {
                $offset = (int) $m[12];
            }
        }

        $filter = $this->parseWhere($where);
        $sort   = $this->parseOrder($order);
        $docs   = $this->find($table, $filter, $sort, $joinT ? 0 : $limit, $joinT ? 0 : $offset);

        if ($joinT) {
            $docs = $this->joinDocs($docs, $joinT, $on, stripos($m[4], 'LEFT') !== false);
            if ($limit) {
                $docs = array_slice($docs, $offset, $limit);
            }
        }

        $this->foundRows = $calc ? $this->count($table, $filter) : count($docs);
        $r = new QueryResult();
        foreach ($docs as $doc) {
            $r->rows[] = $this->project($doc, $fields);
        }
        $r->affected  = count($r->rows);
        $r->foundRows = $this->foundRows;
        return $r;
    }

    private function joinDocs(array $left, $rightTable, $on, $leftJoin)
    {
        if (!preg_match('/`?([A-Za-z0-9_]+)`?\.`?([A-Za-z0-9_]+)`?\s*=\s*`?([A-Za-z0-9_]+)`?\.`?([A-Za-z0-9_]+)`?/', $on, $m)
            && !preg_match('/`?([A-Za-z0-9_]+)`?\s*=\s*`?([A-Za-z0-9_]+)`?/', $on, $m2)
        ) {
            return $left;
        }
        $lk = isset($m[2]) ? $m[2] : $m2[1];
        $rk = isset($m[4]) ? $m[4] : $m2[2];
        $right = $this->find($rightTable, array(), array(), 0, 0);
        $index = array();
        foreach ($right as $doc) {
            $key = isset($doc[$rk]) ? (string) $doc[$rk] : '';
            $index[$key][] = $doc;
        }
        $out = array();
        foreach ($left as $doc) {
            $key = isset($doc[$lk]) ? (string) $doc[$lk] : '';
            if (!empty($index[$key])) {
                foreach ($index[$key] as $rdoc) {
                    $out[] = array_merge($doc, $rdoc);
                }
            } elseif ($leftJoin) {
                $out[] = $doc;
            }
        }
        return $out;
    }

    private function find($table, array $filter, array $sort, $limit, $offset)
    {
        $opts = array();
        if ($sort) {
            $opts['sort'] = $sort;
        }
        if ($limit) {
            $opts['limit'] = (int) $limit;
        }
        if ($offset) {
            $opts['skip'] = (int) $offset;
        }
        $query = new \MongoDB\Driver\Query($filter, $opts);
        $cur   = $this->manager->executeQuery($this->ns($table), $query);
        $out   = array();
        foreach ($cur as $doc) {
            $arr = json_decode(json_encode($doc), true);
            unset($arr['_id']);
            $out[] = $arr;
        }
        return $out;
    }

    private function count($table, array $filter)
    {
        $cmd = new \MongoDB\Driver\Command(array(
            'count' => TableParser::normalizeIdent($table),
            'query' => $filter ? $filter : new \stdClass(),
        ));
        $cur = $this->manager->executeCommand($this->db, $cmd);
        foreach ($cur as $doc) {
            return isset($doc->n) ? (int) $doc->n : 0;
        }
        return 0;
    }

    private function parseWhere($where)
    {
        $where = trim((string) $where);
        if ($where === '' || $where === '1=1' || $where === '1') {
            return array();
        }
        $filter = array();
        $parts  = preg_split('/\s+AND\s+/i', $where);
        foreach ($parts as $part) {
            $part = trim($part);
            if (preg_match('/`?([A-Za-z0-9_]+)`?\s*=\s*(.+)$/s', $part, $m)) {
                $filter[$m[1]] = $this->literal(trim($m[2]));
            } elseif (preg_match('/`?([A-Za-z0-9_]+)`?\s+IN\s*\((.+)\)/is', $part, $m)) {
                $vals = array();
                foreach ($this->splitValues($m[2]) as $v) {
                    $vals[] = $v;
                }
                $filter[$m[1]] = array('$in' => $vals);
            } elseif (preg_match('/`?([A-Za-z0-9_]+)`?\s+LIKE\s+(.+)$/is', $part, $m)) {
                $raw = (string) $this->literal(trim($m[2]));
                $rx  = '^' . str_replace(array('%', '_'), array('.*', '.'), preg_quote($raw, '/')) . '$';
                $rx  = str_replace(array('\\%', '\\_'), array('%', '_'), $rx);
                $filter[$m[1]] = new \MongoDB\BSON\Regex($rx, 'i');
            }
        }
        return $filter;
    }

    private function parseOrder($order)
    {
        $order = trim((string) $order);
        if ($order === '') {
            return array();
        }
        $sort = array();
        foreach ($this->splitCsv($order) as $bit) {
            $bit = trim($bit);
            $dir = 1;
            if (preg_match('/\s+DESC$/i', $bit)) {
                $dir = -1;
                $bit = preg_replace('/\s+DESC$/i', '', $bit);
            } else {
                $bit = preg_replace('/\s+ASC$/i', '', $bit);
            }
            $sort[TableParser::normalizeIdent($bit)] = $dir;
        }
        return $sort;
    }

    private function project(array $doc, $fields)
    {
        $obj = new \stdClass();
        $fields = trim($fields);
        if ($fields === '*' || $fields === '') {
            foreach ($doc as $k => $v) {
                $obj->{$k} = $v;
            }
            return $obj;
        }
        foreach ($this->splitCsv($fields) as $f) {
            $f = trim($f);
            $alias = $f;
            if (preg_match('/\s+AS\s+`?([A-Za-z0-9_]+)`?/i', $f, $m)) {
                $alias = $m[1];
                $f     = trim(preg_replace('/\s+AS\s+.+$/i', '', $f));
            }
            $name = TableParser::normalizeIdent($f);
            $obj->{$alias} = array_key_exists($name, $doc) ? $doc[$name] : null;
        }
        return $obj;
    }

    private function literal($raw)
    {
        $raw = trim((string) $raw);
        if (preg_match("/^'(.*)'$/s", $raw, $m)) {
            return stripcslashes(str_replace("\\'", "'", $m[1]));
        }
        if (is_numeric($raw)) {
            return strpos($raw, '.') !== false ? (float) $raw : (int) $raw;
        }
        if (strcasecmp($raw, 'NULL') === 0) {
            return null;
        }
        return $raw;
    }

    private function splitTuples($sql)
    {
        $sql = trim($sql);
        $out = array();
        $depth = 0;
        $buf = '';
        $len = strlen($sql);
        for ($i = 0; $i < $len; $i++) {
            $ch = $sql[$i];
            if ($ch === '(') {
                $depth++;
                if ($depth === 1) {
                    $buf = '';
                    continue;
                }
            } elseif ($ch === ')') {
                $depth--;
                if ($depth === 0) {
                    $out[] = $buf;
                    $buf = '';
                    continue;
                }
            }
            if ($depth >= 1) {
                $buf .= $ch;
            }
        }
        return $out;
    }

    private function splitValues($sql)
    {
        $vals = array();
        $buf = '';
        $q = null;
        $len = strlen($sql);
        for ($i = 0; $i < $len; $i++) {
            $ch = $sql[$i];
            if ($q) {
                $buf .= $ch;
                if ($ch === $q && ($i === 0 || $sql[$i - 1] !== '\\')) {
                    $q = null;
                }
                continue;
            }
            if ($ch === "'" || $ch === '"') {
                $q = $ch;
                $buf .= $ch;
                continue;
            }
            if ($ch === ',') {
                $vals[] = $this->literal($buf);
                $buf = '';
                continue;
            }
            $buf .= $ch;
        }
        if (trim($buf) !== '') {
            $vals[] = $this->literal($buf);
        }
        return $vals;
    }

    private function splitCsv($sql)
    {
        $parts = array();
        $buf = '';
        $q = null;
        $depth = 0;
        $len = strlen($sql);
        for ($i = 0; $i < $len; $i++) {
            $ch = $sql[$i];
            if ($q) {
                $buf .= $ch;
                if ($ch === $q && ($i === 0 || $sql[$i - 1] !== '\\')) {
                    $q = null;
                }
                continue;
            }
            if ($ch === "'" || $ch === '"') {
                $q = $ch;
                $buf .= $ch;
                continue;
            }
            if ($ch === '(') {
                $depth++;
            } elseif ($ch === ')') {
                $depth--;
            }
            if ($ch === ',' && $depth === 0) {
                $parts[] = $buf;
                $buf = '';
                continue;
            }
            $buf .= $ch;
        }
        if (trim($buf) !== '') {
            $parts[] = $buf;
        }
        return $parts;
    }

    private function guessPk(array $doc)
    {
        foreach (array('ID', 'option_id', 'meta_id', 'umeta_id', 'term_id', 'comment_ID', 'order_id') as $pk) {
            if (array_key_exists($pk, $doc)) {
                return $pk;
            }
        }
        return '';
    }

    private function nextId($table, $pk)
    {
        $docs = $this->find($table, array(), array($pk => -1), 1, 0);
        if ($docs && isset($docs[0][$pk]) && is_numeric($docs[0][$pk])) {
            return ((int) $docs[0][$pk]) + 1;
        }
        return 1;
    }

    private function scalarResult($key, $value)
    {
        $r = new QueryResult();
        $o = new \stdClass();
        $o->{$key} = $value;
        $r->rows = array($o);
        $r->columns = array($key);
        $r->affected = 1;
        return $r;
    }
}
