<?php

declare(strict_types=1);

namespace Thehouseofel\Holidays\Domain\Definition\Concerns;

use BackedEnum;
use Thehouseofel\Holidays\Domain\Definition\CityDefinition;
use Thehouseofel\Holidays\Domain\Definition\CountryDefinition;
use Thehouseofel\Holidays\Domain\Definition\EasterHoliday;
use Thehouseofel\Holidays\Domain\Definition\FixedHoliday;
use Thehouseofel\Holidays\Domain\Definition\NationalDefinition;
use Thehouseofel\Holidays\Domain\Definition\RegionDefinition;
use Thehouseofel\Holidays\Domain\Definition\YearException;
use Thehouseofel\Holidays\Domain\Definition\YearExceptionPatch;
use Thehouseofel\Holidays\Domain\Enums\HolidayEaster;
use Thehouseofel\Holidays\Domain\Enums\HolidayScope;

/**
 * Factorías tipadas para construir las definiciones de festivos.
 * No dependen del container, así que se pueden usar en tests unitarios.
 */
trait BuildsHolidayDefinitions
{
    /**
     * @param RegionDefinition[] $regions
     * @param CityDefinition[]   $cities
     * @param bool               $replace Sustituye por completo la definición previa del país en vez de combinarla.
     */
    public static function country(
        string $country,
        ?NationalDefinition $national = null,
        array $regions = [],
        array $cities = [],
        bool $replace = false,
    ): CountryDefinition {
        return new CountryDefinition($country, $national, $regions, $cities, $replace);
    }

    /**
     * @param FixedHoliday[]|null  $fixed
     * @param EasterHoliday[]|null $easter_holidays
     * @param YearException[]|null $yearly_exceptions
     */
    public static function national(
        ?array $fixed = null,
        ?array $easter_holidays = null,
        ?array $yearly_exceptions = null,
        bool $replace = false,
    ): NationalDefinition {
        return new NationalDefinition($fixed, $easter_holidays, $yearly_exceptions, $replace);
    }

    /**
     * @param FixedHoliday[]|null  $fixed
     * @param EasterHoliday[]|null $easter_holidays
     * @param YearException[]|null $yearly_exceptions
     */
    public static function region(
        string $key,
        ?array $fixed = null,
        ?array $easter_holidays = null,
        ?array $yearly_exceptions = null,
        bool $replace = false,
    ): RegionDefinition {
        return new RegionDefinition($key, $fixed, $easter_holidays, $yearly_exceptions, $replace);
    }

    /**
     * @param FixedHoliday[]|null  $fixed
     * @param EasterHoliday[]|null $easter_holidays
     * @param YearException[]|null $yearly_exceptions
     */
    public static function city(
        string $key,
        ?string $region = null,
        ?array $fixed = null,
        ?array $easter_holidays = null,
        ?array $yearly_exceptions = null,
        bool $replace = false,
    ): CityDefinition {
        return new CityDefinition($key, $region, $fixed, $easter_holidays, $yearly_exceptions, $replace);
    }

    /**
     * @param string      $date Día y mes en formato 'MM-DD'.
     * @param string|null $text Null = traducción del code (lang/{locale}/holidays.php).
     */
    public static function fixed(string $date, BackedEnum|string $code, ?string $text = null): FixedHoliday
    {
        return new FixedHoliday($date, $code, $text);
    }

    /**
     * @param string|null $text Null = traducción del code.
     */
    public static function easter(HolidayEaster $name, ?string $text = null, BackedEnum|string|null $code = null): EasterHoliday
    {
        return new EasterHoliday($name, $text, $code);
    }

    /**
     * @param string|null $newDate 'YYYY-MM-DD' o 'MM-DD'. Null = ese año no se celebra / no se traslada.
     * @param string|null $text    Null = traducción del code + sufijo "(trasladado)".
     */
    public static function yearException(
        int $year,
        BackedEnum|string $code,
        ?string $newDate = null,
        ?string $text = null,
    ): YearException {
        return new YearException($year, $code, $newDate, $text);
    }

    /**
     * Excepción anual sobre definiciones ya registradas.
     *
     * @param HolidayScope|string|null $for     'country' (o 'national'), 'region' o 'city'. Null = se busca por el code.
     * @param string|null              $name    Código del país, región o ciudad. Null = se busca por el code.
     * @param string|null              $country Para desambiguar cuando una ciudad/región existe en varios países.
     */
    public static function addYearException(
        int $year,
        BackedEnum|string $code,
        ?string $newDate = null,
        ?string $text = null,
        HolidayScope|string|null $for = null,
        ?string $name = null,
        ?string $country = null,
    ): YearExceptionPatch {
        return new YearExceptionPatch(new YearException($year, $code, $newDate, $text), $for, $name, $country);
    }
}
