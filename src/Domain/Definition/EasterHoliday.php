<?php

declare(strict_types=1);

namespace Thehouseofel\Holidays\Domain\Definition;

use BackedEnum;
use Thehouseofel\Holidays\Domain\Enums\HolidayEaster;
use Thehouseofel\Holidays\Domain\Support\Dates;

/**
 * Festivo móvil relativo al Domingo de Pascua. Si no se indica "code" se usa el valor del enum.
 */
final class EasterHoliday
{
    public readonly string $code;

    public function __construct(
        public readonly HolidayEaster $name,
        public readonly string $text,
        BackedEnum|string|null $code = null,
    ) {
        $this->code = Dates::normalizeCode($code ?? $name);
    }

    public function dateFor(int $year): string
    {
        return Dates::addDays(Dates::easterSunday($year), $this->name->offset());
    }
}
