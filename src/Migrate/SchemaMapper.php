<?php
/**
 * تبدیل CREATE TABLE مای‌اس‌کیوال به موتور مقصد.
 *
 * @package HamtaDbEngine
 */

namespace HamtaDbEngine\Migrate;

use HamtaDbEngine\SqlTranslator;

final class SchemaMapper
{
    public static function createSql($mysqlCreate, $engine)
    {
        $engine = strtolower((string) $engine);
        if ($engine === 'mysql') {
            return $mysqlCreate;
        }
        $translator = new SqlTranslator();
        return $translator->translateDdl($mysqlCreate, $engine);
    }

    public static function mongoCollection($table)
    {
        return (string) $table;
    }
}
