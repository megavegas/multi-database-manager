<?php
/**
 * نتیجهٔ یک کوئری مستقل از موتور.
 *
 * @package HamtaDbEngine
 */

namespace HamtaDbEngine;

final class QueryResult
{
    /** @var array<int,object> */
    public $rows = array();

    /** @var int */
    public $affected = 0;

    /** @var int */
    public $insertId = 0;

    /** @var string */
    public $error = '';

    /** @var int */
    public $foundRows = 0;

    /** @var array<int,string> */
    public $columns = array();

    /** @var bool */
    public $ok = true;

    public static function fail($message)
    {
        $r        = new self();
        $r->ok    = false;
        $r->error = (string) $message;
        return $r;
    }
}
