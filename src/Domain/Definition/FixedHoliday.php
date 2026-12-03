<?php

declare(strict_types=1);

namespace Thehouseofel\Holidays\Domain\Definition;

use BackedEnum;
use Thehouseofel\Holidays\Domain\Exceptions\InvalidHolidayDefinition;
use Thehouseofel\Holidays\Domain\Support\Dates;

/**
 * Festivo que se repite cada año en el mismo día ('MM-DD').
 */
final class FixedHoliday
{
    public readonly string $date;
    public readonly string $code;
    public readonly string $text;

    public function __construct(string $date, BackedEnum|string $code, string $text)
    {
        $date = trim($date);

        if (!Dates::isValidMonthDay($date)) {
            throw new InvalidHolidayDefinition("Fecha '$date' no válida para un festivo fijo. Formato esperado: 'MM-DD'.");
        }

        $this->date = $date;
        $this->code = Dates::normalizeCode($code);
        $this->text = $text;
    }

    public function dateFor(int $year): ?string
    {
        return Dates::fromMonthDay($year, $this->date);
    }
}
