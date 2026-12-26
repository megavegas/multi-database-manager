<?php
/**
 * استخراج نام جدول از SQL وردپرس/ووکامرس.
 *
 * @package HamtaDbEngine
 */

namespace HamtaDbEngine;

final class TableParser
{
    /**
     * @return string[]
     */
    public static function tables($sql)
    {
        $sql = self::stripComments((string) $sql);
        $sql = self::maskStrings($sql);
        $found = array();

        $patterns = array(
            '/\b(?:from|join|into|update|table|describe|desc)\s+((?:`[^`]+`|"[^"]+"|\[[^\]]+\]|[A-Za-z0-9_]+)(?:\s*\.\s*(?:`[^`]+`|"[^"]+"|\[[^\]]+\]|[A-Za-z0-9_]+))?)/i',
            '/\b(?:show\s+(?:full\s+)?columns\s+from|show\s+index\s+from|show\s+indexes\s+from|show\s+keys\s+from|show\s+create\s+table)\s+((?:`[^`]+`|"[^"]+"|\[[^\]]+\]|[A-Za-z0-9_]+))/i',
        );

        foreach ($patterns as $pattern) {
            if (preg_match_all($pattern, $sql, $m)) {
                foreach ($m[1] as $raw) {
                    $name = self::normalizeIdent($raw);
                    if ($name !== '' && !self::isKeyword($name)) {
                        $found[$name] = true;
                    }
                }
            }
        }

        return array_keys($found);
    }

    public static function firstTable($sql)
    {
        $tables = self::tables($sql);
        return $tables ? $tables[0] : '';
    }

    public static function stripComments($sql)
    {
        $sql = preg_replace('/\/\*.*?\*\//s', ' ', $sql);
        $sql = preg_replace('/--[^\n]*/', ' ', $sql);
        $sql = preg_replace('/#[^\n]*/', ' ', $sql);
        return (string) $sql;
    }

    public static function maskStrings($sql)
    {
        return (string) preg_replace_callback(
            "/'(?:\\\\'|[^'])*'|\"(?:\\\\\"|[^\"])*\"/",
            static function () {
                return "''";
            },
            $sql
        );
    }

    public static function normalizeIdent($raw)
    {
        $raw = trim((string) $raw);
        $raw = str_replace(array('`', '"', '[', ']'), '', $raw);
        $raw = preg_replace('/\s+/', '', $raw);
        if (strpos($raw, '.') !== false) {
            $parts = explode('.', $raw);
            $raw   = end($parts);
        }
        return (string) $raw;
    }

    private static function isKeyword($name)
    {
        static $words = array(
            'select' => 1, 'where' => 1, 'set' => 1, 'values' => 1, 'dual' => 1,
            'as' => 1, 'on' => 1, 'using' => 1, 'index' => 1, 'database' => 1,
        );
        return isset($words[strtolower($name)]);
    }
}
