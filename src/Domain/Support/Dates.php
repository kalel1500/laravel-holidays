<?php

declare(strict_types=1);

namespace Thehouseofel\Holidays\Domain\Support;

use BackedEnum;
use DateTimeImmutable;
use DateTimeZone;
use Thehouseofel\Holidays\Domain\Exceptions\InvalidHolidayDefinition;

/**
 * Utilidades puras de fechas (sin dependencias de Laravel/Carbon).
 * Todas las fechas se manejan como strings 'Y-m-d'.
 */
final class Dates
{
    /**
     * Domingo de Pascua (calendario gregoriano) mediante el algoritmo de Meeus/Jones/Butcher.
     */
    public static function easterSunday(int $year): string
    {
        $a = $year % 19;
        $b = intdiv($year, 100);
        $c = $year % 100;
        $d = intdiv($b, 4);
        $e = $b % 4;
        $f = intdiv($b + 8, 25);
        $g = intdiv($b - $f + 1, 3);
        $h = (19 * $a + $b - $d - $g + 15) % 30;
        $i = intdiv($c, 4);
        $k = $c % 4;
        $l = (32 + 2 * $e + 2 * $i - $h - $k) % 7;
        $m = intdiv($a + 11 * $h + 22 * $l, 451);
        $month = intdiv($h + $l - 7 * $m + 114, 31);
        $day = (($h + $l - 7 * $m + 114) % 31) + 1;

        return sprintf('%04d-%02d-%02d', $year, $month, $day);
    }

    public static function addDays(string $date, int $days): string
    {
        return self::toDate($date)->modify(sprintf('%+d days', $days))->format('Y-m-d');
    }

    public static function isSunday(string $date): bool
    {
        return self::toDate($date)->format('N') === '7';
    }

    public static function isValidMonthDay(string $monthDay): bool
    {
        if (!preg_match('/^(\d{2})-(\d{2})$/', $monthDay, $m)) {
            return false;
        }

        // Año bisiesto para aceptar '02-29'
        return checkdate((int) $m[1], (int) $m[2], 2000);
    }

    public static function isValidDate(string $date): bool
    {
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $m)) {
            return false;
        }

        return checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
    }

    /**
     * Devuelve 'Y-m-d' si el 'm-d' existe en ese año (p.ej. '02-29' solo en bisiestos).
     */
    public static function fromMonthDay(int $year, string $monthDay): ?string
    {
        $date = sprintf('%04d-%s', $year, $monthDay);

        return self::isValidDate($date) ? $date : null;
    }

    public static function year(string $date): int
    {
        return (int) substr($date, 0, 4);
    }

    public static function toDate(string $date, ?DateTimeZone $timezone = null): DateTimeImmutable
    {
        return new DateTimeImmutable($date . ' 00:00:00', $timezone ?? new DateTimeZone('UTC'));
    }

    public static function normalizeCode(BackedEnum|string $code): string
    {
        $value = trim((string) ($code instanceof BackedEnum ? $code->value : $code));

        if ($value === '') {
            throw new InvalidHolidayDefinition('El "code" de un festivo no puede estar vacío.');
        }

        return $value;
    }

    public static function normalizeKey(string $key): string
    {
        $value = strtolower(trim($key));

        if ($value === '') {
            throw new InvalidHolidayDefinition('La clave de un país, región o ciudad no puede estar vacía.');
        }

        return $value;
    }
}
