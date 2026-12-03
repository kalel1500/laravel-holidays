<?php

declare(strict_types=1);

namespace Thehouseofel\Holidays\Domain\Enums;

/**
 * Catálogo de códigos de festivos conocidos.
 *
 * El "code" identifica un festivo de forma estable entre definiciones, de manera que
 * se pueda sobrescribir, trasladar (yearException) o detectar si cae en domingo.
 * No es obligatorio usar este enum: cualquier string o BackedEnum propio es válido.
 */
enum HolidayDay: string
{
    // Comunes
    case newYear              = 'new_year';
    case threeKingsDay        = 'three_kings_day';
    case stJosephDay          = 'st_joseph_day';
    case labourDay            = 'labour_day';
    case assumptionDay        = 'assumption_day';
    case allSaintsDay         = 'all_saints_day';
    case immaculateConception = 'immaculate_conception';
    case christmasDay         = 'christmas_day';
    case stStephenDay         = 'st_stephen_day';
    case stJamesDay           = 'st_james_day';

    // España
    case nationalDayOfSpain = 'national_day_of_spain';
    case constitutionDay    = 'constitution_day';

    // Comunidades autónomas
    case santJoan               = 'sant_joan';
    case nationalDayOfCatalonia = 'national_day_of_catalonia';
    case communityOfMadridDay   = 'community_of_madrid_day';

    // Ciudades
    case laMerce = 'la_merce';

    /**
     * Texto por defecto (inglés). Las traducciones están en lang/{locale}/holidays.php.
     */
    public function label(): string
    {
        return match ($this) {
            self::newYear                => "New Year's Day",
            self::threeKingsDay          => 'Epiphany',
            self::stJosephDay            => "St. Joseph's Day",
            self::labourDay              => 'Labour Day',
            self::assumptionDay          => 'Assumption Day',
            self::allSaintsDay           => "All Saints' Day",
            self::immaculateConception   => 'Immaculate Conception',
            self::christmasDay           => 'Christmas Day',
            self::stStephenDay           => "St. Stephen's Day",
            self::stJamesDay             => "St. James' Day",
            self::nationalDayOfSpain     => 'National Day of Spain',
            self::constitutionDay        => 'Constitution Day',
            self::santJoan               => "St. John's Day",
            self::nationalDayOfCatalonia => 'National Day of Catalonia',
            self::communityOfMadridDay   => 'Community of Madrid Day',
            self::laMerce                => 'La Mercè',
        };
    }
}
