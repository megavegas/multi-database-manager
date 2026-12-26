<?php
/**
 * نقشهٔ دامنه: هسته وردپرس در برابر فروشگاه ووکامرس.
 *
 * @package HamtaDbEngine
 */

namespace HamtaDbEngine;

use HamtaDbEngine\Woo\CommerceCatalog;

final class DomainMap
{
    const CORE     = 'core';
    const COMMERCE = 'commerce';

    /** @var array */
    private $config;

    public function __construct(array $config)
    {
        $this->config = $config;
    }

    public function commerceEnabled()
    {
        return !empty($this->config['domains']['commerce']['enabled']);
    }

    public function domainForTable($table)
    {
        if ($this->commerceEnabled() && CommerceCatalog::isCommerceTable($table)) {
            return self::COMMERCE;
        }
        return self::CORE;
    }

    /**
     * @param string[] $tables
     * @return array{mode:string,domain:string,domains:string[]}
     */
    public function resolve(array $tables)
    {
        if (!$tables) {
            return array(
                'mode'    => 'single',
                'domain'  => self::CORE,
                'domains' => array(self::CORE),
            );
        }

        $domains = array();
        foreach ($tables as $table) {
            $domains[$this->domainForTable($table)] = true;
        }
        $list = array_keys($domains);

        if (count($list) === 1) {
            return array(
                'mode'    => 'single',
                'domain'  => $list[0],
                'domains' => $list,
            );
        }

        return array(
            'mode'    => 'mixed',
            'domain'  => self::CORE,
            'domains' => $list,
        );
    }
}
