<?php

declare(strict_types=1);

namespace Thehouseofel\Holidays\Infrastructure\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static string[] get()
 * @method static string[] for(?string $country = null, ?int $year = null, ?array $years = null, ?string $region = null, ?string $city = null)
 * @method static \Thehouseofel\Holidays\Domain\Objects\ResolvedHoliday[] detailed(?string $country = null, ?int $year = null, ?array $years = null, ?string $region = null, ?string $city = null)
 * @method static bool isHoliday(string|\DateTimeInterface $date, ?string $country = null, ?string $region = null, ?string $city = null)
 * @method static void clearCache()
 *
 * @see \Thehouseofel\Holidays\Infrastructure\Support\HolidaysManager
 */
class Holidays extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'thehouseofel.holidays';
    }
}
