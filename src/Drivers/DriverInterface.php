<?php
/**
 * قرارداد درایور موتور دیتابیس.
 *
 * @package HamtaDbEngine
 */

namespace HamtaDbEngine\Drivers;

use HamtaDbEngine\QueryResult;

interface DriverInterface
{
    public function engine();

    public function connect();

    public function disconnect();

    public function ping();

    /**
     * @return QueryResult
     */
    public function query($sql);

    public function escape($value);

    public function serverInfo();

    public function lastFoundRows();

    /**
     * @return string[]
     */
    public function listTables();

    public function tableExists($table);

    /**
     * @return array<int,array<string,mixed>>
     */
    public function describeTable($table);

    /**
     * @return mixed
     */
    public function nativeHandle();
}
