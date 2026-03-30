<?php

declare(strict_types=1);

namespace Arseno25\DynamicServers\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @see \Arseno25\DynamicServers\DynamicServers
 */
class DynamicServers extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'arseno25.dynamic-servers';
    }
}
