<?php

declare(strict_types=1);

namespace Thehouseofel\Holidays\Domain\Definition;

use BackedEnum;
use Thehouseofel\Holidays\Domain\Enums\HolidayEaster;
use Thehouseofel\Holidays\Domain\Support\Dates;

/**
 * Festivo móvil relativo al Domingo de Pascua. Si no se indica "code" se usa el valor del enum.
 * Sin $text se usa la traducción de su code (o, si no existe, la del enum).
 */
final class EasterHoliday
{
    public readonly string $code;
    public readonly ?string $text;

    public function __construct(
        public readonly HolidayEaster $name,
        ?string $text = null,
        BackedEnum|string|null $code = null,
    ) {
        $this->code = Dates::normalizeCode($code ?? $name);
        $this->text = $text === null || trim($text) === '' ? null : $text;
    }

    public function dateFor(int $year): string
    {
        return Dates::addDays(Dates::easterSunday($year), $this->name->offset());
    }
}
