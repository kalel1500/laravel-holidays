<?php

declare(strict_types=1);

namespace Thehouseofel\Holidays\Domain\Definition;

use BackedEnum;
use Thehouseofel\Holidays\Domain\Exceptions\InvalidHolidayDefinition;
use Thehouseofel\Holidays\Domain\Support\Dates;

/**
 * Excepción puntual de un año para el festivo identificado por "code":
 *
 * - Si el code existe en el mismo nivel y se indica newDate → el festivo se traslada a esa fecha.
 * - Si el code existe en el mismo nivel y newDate es null   → ese año no se celebra / no se traslada
 *   (sirve también para "confirmar" que un festivo que cae en domingo no tiene sustituto).
 * - Si el code no existe en el mismo nivel (heredado de un nivel superior o nuevo) y se indica
 *   newDate → se añade como festivo de ese nivel para ese año.
 *
 * newDate admite 'YYYY-MM-DD' o 'MM-DD' (se completa con $year) y debe pertenecer al mismo año.
 *
 * Sin $text el texto se genera automáticamente: traducción del code + sufijo "(trasladado)"
 * si es un traslado. Con $text se usa tal cual (sin sufijo).
 */
final class YearException
{
    public readonly string $code;
    public readonly ?string $newDate;

    public function __construct(
        public readonly int $year,
        BackedEnum|string $code,
        ?string $newDate = null,
        public readonly ?string $text = null,
    ) {
        $this->code = Dates::normalizeCode($code);
        $this->newDate = $newDate === null ? null : self::normalizeDate($year, trim($newDate));
    }

    public function key(): string
    {
        return $this->year . ':' . $this->code;
    }

    private static function normalizeDate(int $year, string $date): string
    {
        if (Dates::isValidMonthDay($date)) {
            $date = $year . '-' . $date;
        }

        if (!Dates::isValidDate($date)) {
            throw new InvalidHolidayDefinition("Fecha '$date' no válida en yearException. Formato esperado: 'YYYY-MM-DD' o 'MM-DD'.");
        }

        if (Dates::year($date) !== $year) {
            throw new InvalidHolidayDefinition("La fecha '$date' de la yearException no pertenece al año $year.");
        }

        return $date;
    }
}
