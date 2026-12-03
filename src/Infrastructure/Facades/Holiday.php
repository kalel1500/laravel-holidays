<?php

declare(strict_types=1);

namespace Thehouseofel\Holidays\Infrastructure\Facades;

use Illuminate\Support\Facades\Facade;
use Thehouseofel\Holidays\Domain\Definition\Concerns\BuildsHolidayDefinitions;

/**
 * Definición de festivos.
 *
 * Las factorías (country, national, region, city, fixed, easter, yearException,
 * addYearException) son métodos estáticos reales que no necesitan el container.
 * El resto de métodos se delegan en el DefinitionRegistry.
 *
 * @method static \Thehouseofel\Holidays\Domain\Definition\DefinitionRegistry define(\Thehouseofel\Holidays\Domain\Definition\CountryDefinition|\Thehouseofel\Holidays\Domain\Definition\YearExceptionPatch ...$items)
 * @method static array<string, \Thehouseofel\Holidays\Domain\Definition\CountryDefinition> countries()
 * @method static \Thehouseofel\Holidays\Domain\Definition\CountryDefinition|null getCountry(string $code)
 * @method static \Thehouseofel\Holidays\Domain\Definition\DefinitionRegistry flush(bool $withDefaults = false)
 *
 * @see \Thehouseofel\Holidays\Domain\Definition\DefinitionRegistry
 */
class Holiday extends Facade
{
    use BuildsHolidayDefinitions;

    protected static function getFacadeAccessor(): string
    {
        return 'thehouseofel.holiday';
    }
}
