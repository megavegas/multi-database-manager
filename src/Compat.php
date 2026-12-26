<?php
/**
 * سازگاری با PHP 7.4 — بدون توابع فقط-۸.
 *
 * @package HamtaDbEngine
 */

namespace HamtaDbEngine;

final class Compat
{
    public static function startsWith($haystack, $needle)
    {
        $haystack = (string) $haystack;
        $needle   = (string) $needle;
        if ($needle === '') {
            return true;
        }
        return strpos($haystack, $needle) === 0;
    }

    public static function contains($haystack, $needle)
    {
        $haystack = (string) $haystack;
        $needle   = (string) $needle;
        if ($needle === '') {
            return true;
        }
        return strpos($haystack, $needle) !== false;
    }

    public static function endsWith($haystack, $needle)
    {
        $haystack = (string) $haystack;
        $needle   = (string) $needle;
        if ($needle === '') {
            return true;
        }
        $len = strlen($needle);
        return substr($haystack, -$len) === $needle;
    }
}
