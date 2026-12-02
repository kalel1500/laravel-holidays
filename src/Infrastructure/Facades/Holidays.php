<?php

declare(strict_types=1);

namespace Thehouseofel\Holidays\Infrastructure\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static array forBcn(?int $year = null)
 *
 * @see \Thehouseofel\Holidays\Infrastructure\Support\HolidaysManager
 */
class Holidays extends Facade
{
    /**
     * Get the registered name of the component.
     */
    protected static function getFacadeAccessor(): string
    {
        return 'thehouseofel.holidays';
    }
}
