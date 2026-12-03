<?php

declare(strict_types=1);

namespace Thehouseofel\Holidays\Domain\Enums;

/**
 * Festivos móviles calculados a partir del Domingo de Pascua (calendario gregoriano).
 */
enum HolidayEaster: string
{
    case carnivalMonday  = 'carnival_monday';
    case carnivalTuesday = 'carnival_tuesday';
    case ashWednesday    = 'ash_wednesday';
    case palmSunday      = 'palm_sunday';
    case maundyThursday  = 'maundy_thursday';
    case goodFriday      = 'good_friday';
    case holySaturday    = 'holy_saturday';
    case easterSunday    = 'easter_sunday';
    case easterMonday    = 'easter_monday';
    case ascensionDay    = 'ascension_day';
    case whitSunday      = 'whit_sunday';
    case whitMonday      = 'whit_monday';
    case corpusChristi   = 'corpus_christi';

    /**
     * Días de diferencia respecto al Domingo de Pascua.
     */
    public function offset(): int
    {
        return match ($this) {
            self::carnivalMonday  => -48,
            self::carnivalTuesday => -47,
            self::ashWednesday    => -46,
            self::palmSunday      => -7,
            self::maundyThursday  => -3,
            self::goodFriday      => -2,
            self::holySaturday    => -1,
            self::easterSunday    => 0,
            self::easterMonday    => 1,
            self::ascensionDay    => 39,
            self::whitSunday      => 49,
            self::whitMonday      => 50,
            self::corpusChristi   => 60,
        };
    }

    /**
     * Texto por defecto (inglés). Las traducciones están en lang/{locale}/holidays.php.
     */
    public function label(): string
    {
        return match ($this) {
            self::carnivalMonday  => 'Carnival Monday',
            self::carnivalTuesday => 'Carnival Tuesday',
            self::ashWednesday    => 'Ash Wednesday',
            self::palmSunday      => 'Palm Sunday',
            self::maundyThursday  => 'Maundy Thursday',
            self::goodFriday      => 'Good Friday',
            self::holySaturday    => 'Holy Saturday',
            self::easterSunday    => 'Easter Sunday',
            self::easterMonday    => 'Easter Monday',
            self::ascensionDay    => 'Ascension Day',
            self::whitSunday      => 'Whit Sunday',
            self::whitMonday      => 'Whit Monday',
            self::corpusChristi   => 'Corpus Christi',
        };
    }
}
