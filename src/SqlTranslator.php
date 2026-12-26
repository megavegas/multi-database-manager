<?php
/**
 * ترجمهٔ گویش MySQL وردپرس به موتور مقصد.
 *
 * @package HamtaDbEngine
 */

namespace HamtaDbEngine;

final class SqlTranslator
{
    public function translate($sql, $engine)
    {
        $engine = strtolower((string) $engine);
        $sql    = (string) $sql;
        if ($engine === 'mysql' || $engine === 'mongo' || $sql === '') {
            return $sql;
        }

        $bag = array();
        $sql = $this->protect($sql, $bag);

        $sql = $this->rewriteLimit($sql, $engine);
        $sql = $this->rewriteFunctions($sql, $engine);
        $sql = $this->rewriteDdl($sql, $engine);
        $sql = $this->rewriteDml($sql, $engine);
        $sql = $this->rewriteQuotes($sql, $engine);

        return $this->restore($sql, $bag);
    }

    public function translateDdl($sql, $engine)
    {
        return $this->translate($sql, $engine);
    }

    private function protect($sql, array &$bag)
    {
        return (string) preg_replace_callback(
            "/'(?:\\\\'|[^'])*'|\"(?:\\\\\"|[^\"])*\"/",
            static function ($m) use (&$bag) {
                $key       = '___HAMTA_STR_' . count($bag) . '___';
                $bag[$key] = $m[0];
                return $key;
            },
            $sql
        );
    }

    private function restore($sql, array $bag)
    {
        if (!$bag) {
            return $sql;
        }
        return strtr($sql, $bag);
    }

    private function rewriteQuotes($sql, $engine)
    {
        if ($engine === 'sqlsrv') {
            return (string) preg_replace('/`([^`]+)`/', '[$1]', $sql);
        }
        return (string) preg_replace('/`([^`]+)`/', '"$1"', $sql);
    }

    private function rewriteLimit($sql, $engine)
    {
        if ($engine === 'sqlsrv') {
            if (preg_match('/\sLIMIT\s+(\d+)\s*,\s*(\d+)\s*$/i', $sql, $m)) {
                $sql = preg_replace('/\sLIMIT\s+\d+\s*,\s*\d+\s*$/i', '', $sql);
                $sql = $this->ensureOrderBy($sql);
                return $sql . ' OFFSET ' . (int) $m[1] . ' ROWS FETCH NEXT ' . (int) $m[2] . ' ROWS ONLY';
            }
            if (preg_match('/\sLIMIT\s+(\d+)\s+OFFSET\s+(\d+)\s*$/i', $sql, $m)) {
                $sql = preg_replace('/\sLIMIT\s+\d+\s+OFFSET\s+\d+\s*$/i', '', $sql);
                $sql = $this->ensureOrderBy($sql);
                return $sql . ' OFFSET ' . (int) $m[2] . ' ROWS FETCH NEXT ' . (int) $m[1] . ' ROWS ONLY';
            }
            if (preg_match('/\sLIMIT\s+(\d+)\s*$/i', $sql, $m)) {
                $sql = preg_replace('/\sLIMIT\s+\d+\s*$/i', '', $sql);
                if (preg_match('/^\s*SELECT\s/i', $sql) && !preg_match('/^\s*SELECT\s+TOP\s+/i', $sql)) {
                    $sql = preg_replace('/^\s*SELECT\s+/i', 'SELECT TOP ' . (int) $m[1] . ' ', $sql, 1);
                }
                return $sql;
            }
            return $sql;
        }

        if (preg_match('/\sLIMIT\s+(\d+)\s*,\s*(\d+)/i', $sql, $m)) {
            $sql = preg_replace('/\sLIMIT\s+\d+\s*,\s*\d+/i', ' LIMIT ' . (int) $m[2] . ' OFFSET ' . (int) $m[1], $sql);
        }
        return $sql;
    }

    private function ensureOrderBy($sql)
    {
        if (!preg_match('/\sORDER\s+BY\s/i', $sql)) {
            $sql .= ' ORDER BY (SELECT NULL)';
        }
        return $sql;
    }

    private function rewriteFunctions($sql, $engine)
    {
        $sql = preg_replace('/\bIFNULL\s*\(/i', 'COALESCE(', $sql);
        $sql = preg_replace('/\bSQL_CALC_FOUND_ROWS\b/i', '', $sql);

        if ($engine === 'pgsql') {
            $sql = preg_replace('/\bNOW\s*\(\s*\)/i', 'CURRENT_TIMESTAMP', $sql);
            $sql = preg_replace('/\bRAND\s*\(\s*\)/i', 'RANDOM()', $sql);
            $sql = preg_replace('/\bGROUP_CONCAT\s*\(/i', 'STRING_AGG(', $sql);
            $sql = preg_replace('/\bUNIX_TIMESTAMP\s*\(\s*\)/i', 'EXTRACT(EPOCH FROM NOW())', $sql);
            $sql = preg_replace('/\bDATABASE\s*\(\s*\)/i', 'CURRENT_DATABASE()', $sql);
        } elseif ($engine === 'sqlite') {
            $sql = preg_replace('/\bNOW\s*\(\s*\)/i', "datetime('now')", $sql);
            $sql = preg_replace('/\bRAND\s*\(\s*\)/i', 'RANDOM()', $sql);
            $sql = preg_replace('/\bUNIX_TIMESTAMP\s*\(\s*\)/i', "strftime('%s','now')", $sql);
            $sql = preg_replace('/\bDATABASE\s*\(\s*\)/i', "'main'", $sql);
        } elseif ($engine === 'sqlsrv') {
            $sql = preg_replace('/\bNOW\s*\(\s*\)/i', 'GETDATE()', $sql);
            $sql = preg_replace('/\bRAND\s*\(\s*\)/i', 'RAND()', $sql);
            $sql = preg_replace('/\bIFNULL\s*\(/i', 'ISNULL(', $sql);
            $sql = preg_replace('/\bUNIX_TIMESTAMP\s*\(\s*\)/i', 'DATEDIFF(SECOND, \'1970-01-01\', GETUTCDATE())', $sql);
            $sql = preg_replace('/\bDATABASE\s*\(\s*\)/i', 'DB_NAME()', $sql);
        }

        $sql = preg_replace('/DATE_SUB\s*\(\s*([^,]+)\s*,\s*INTERVAL\s+(\d+)\s+(DAY|HOUR|MINUTE|MONTH|YEAR)\s*\)/i', $this->dateShift($engine, '-'), $sql);
        $sql = preg_replace('/DATE_ADD\s*\(\s*([^,]+)\s*,\s*INTERVAL\s+(\d+)\s+(DAY|HOUR|MINUTE|MONTH|YEAR)\s*\)/i', $this->dateShift($engine, '+'), $sql);

        return (string) $sql;
    }

    private function dateShift($engine, $sign)
    {
        if ($engine === 'pgsql') {
            return "($1 {$sign} INTERVAL '$2 $3')";
        }
        if ($engine === 'sqlite') {
            $op = $sign === '-' ? '-' : '+';
            return "datetime($1, '{$op}$2 $3')";
        }
        if ($engine === 'sqlsrv') {
            $fn = $sign === '-' ? 'DATEADD' : 'DATEADD';
            $n  = $sign === '-' ? '-$2' : '$2';
            return "{$fn}($3, {$n}, $1)";
        }
        return '$0';
    }

    private function rewriteDdl($sql, $engine)
    {
        if (!preg_match('/^\s*(CREATE|ALTER)\s+/i', $sql)) {
            return $sql;
        }

        $sql = preg_replace('/\sENGINE\s*=\s*\w+/i', '', $sql);
        $sql = preg_replace('/\sDEFAULT\s+CHARSET\s*=\s*\w+/i', '', $sql);
        $sql = preg_replace('/\sCHARSET\s*=\s*\w+/i', '', $sql);
        $sql = preg_replace('/\sCOLLATE\s*=?\s*\w+/i', '', $sql);
        $sql = preg_replace('/\sUNSIGNED\b/i', '', $sql);
        $sql = preg_replace('/\sAUTO_INCREMENT\s*=\s*\d+/i', '', $sql);
        $sql = preg_replace('/\bUNSIGNED\b/i', '', $sql);
        $sql = preg_replace('/\bLONGTEXT\b/i', $engine === 'sqlsrv' ? 'NVARCHAR(MAX)' : 'TEXT', $sql);
        $sql = preg_replace('/\bMEDIUMTEXT\b/i', $engine === 'sqlsrv' ? 'NVARCHAR(MAX)' : 'TEXT', $sql);
        $sql = preg_replace('/\bTINYTEXT\b/i', $engine === 'sqlsrv' ? 'NVARCHAR(255)' : 'TEXT', $sql);
        $sql = preg_replace('/\bDATETIME\b/i', $engine === 'sqlite' ? 'TEXT' : ($engine === 'sqlsrv' ? 'DATETIME2' : 'TIMESTAMP'), $sql);
        $sql = preg_replace('/\bTINYINT\s*\(\s*1\s*\)/i', $engine === 'pgsql' ? 'SMALLINT' : 'INTEGER', $sql);

        $intAi = '(BIGINT|INT|INTEGER|SMALLINT|MEDIUMINT|TINYINT)(?:\s*\(\s*\d+\s*\))?\s+NOT\s+NULL\s+AUTO_INCREMENT';
        if ($engine === 'pgsql') {
            $sql = preg_replace('/\bBIGINT(?:\s*\(\s*\d+\s*\))?\s+NOT\s+NULL\s+AUTO_INCREMENT\b/i', 'BIGSERIAL', $sql);
            $sql = preg_replace('/\b(?:INT|INTEGER|SMALLINT|MEDIUMINT|TINYINT)(?:\s*\(\s*\d+\s*\))?\s+NOT\s+NULL\s+AUTO_INCREMENT\b/i', 'SERIAL', $sql);
            $sql = preg_replace('/\bAUTO_INCREMENT\b/i', '', $sql);
            $sql = preg_replace('/\bUNIQUE\s+KEY\s+\S+\s*(\([^)]+\))/i', 'UNIQUE $1', $sql);
            $sql = preg_replace('/\bKEY\s+\S+\s*(\([^)]+\))/i', '', $sql);
        } elseif ($engine === 'sqlite') {
            $sql = preg_replace('/\b' . $intAi . '\b/i', 'INTEGER', $sql);
            $sql = preg_replace('/\bAUTO_INCREMENT\b/i', '', $sql);
            $sql = preg_replace('/\bUNIQUE\s+KEY\s+\S+\s*(\([^)]+\))/i', 'UNIQUE $1', $sql);
            $sql = preg_replace('/,\s*KEY\s+\S+\s*\([^)]+\)/i', '', $sql);
            $sql = preg_replace('/\bKEY\s+\S+\s*(\([^)]+\))/i', '', $sql);
        } elseif ($engine === 'sqlsrv') {
            $sql = preg_replace('/\bBIGINT(?:\s*\(\s*\d+\s*\))?\s+NOT\s+NULL\s+AUTO_INCREMENT\b/i', 'BIGINT IDENTITY(1,1) NOT NULL', $sql);
            $sql = preg_replace('/\b(?:INT|INTEGER|SMALLINT|MEDIUMINT|TINYINT)(?:\s*\(\s*\d+\s*\))?\s+NOT\s+NULL\s+AUTO_INCREMENT\b/i', 'INT IDENTITY(1,1) NOT NULL', $sql);
            $sql = preg_replace('/\bAUTO_INCREMENT\b/i', 'IDENTITY(1,1)', $sql);
            $sql = preg_replace('/\bUNIQUE\s+KEY\s+\S+\s*(\([^)]+\))/i', 'UNIQUE $1', $sql);
            $sql = preg_replace('/,\s*KEY\s+\S+\s*\([^)]+\)/i', '', $sql);
        }

        $sql = preg_replace('/,\s*\)/', ')', $sql);
        return (string) $sql;
    }

    private function rewriteDml($sql, $engine)
    {
        if ($engine === 'sqlite') {
            $sql = preg_replace('/^\s*INSERT\s+IGNORE\s+/i', 'INSERT OR IGNORE ', $sql);
            $sql = preg_replace('/^\s*REPLACE\s+INTO\s+/i', 'INSERT OR REPLACE INTO ', $sql);
        } elseif ($engine === 'pgsql') {
            $sql = preg_replace('/^\s*INSERT\s+IGNORE\s+/i', 'INSERT ', $sql);
        } elseif ($engine === 'sqlsrv') {
            $sql = preg_replace('/^\s*INSERT\s+IGNORE\s+/i', 'INSERT ', $sql);
        }

        $sql = preg_replace('/\bON\s+DUPLICATE\s+KEY\s+UPDATE\b/i', '___HAMTA_UPSERT___', $sql);
        return (string) $sql;
    }
}
