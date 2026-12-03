<?php

declare(strict_types=1);

namespace Thehouseofel\Holidays\Domain\Support;

use Thehouseofel\Holidays\Domain\Contracts\HolidayTranslator;
use Thehouseofel\Holidays\Domain\Enums\HolidayDay;
use Thehouseofel\Holidays\Domain\Enums\HolidayEaster;

/**
 * Traductor por defecto del dominio: no necesita el container ni ficheros de idioma.
 *
 * Usa el texto en inglés de los enums (HolidayDay::label(), HolidayEaster::label()).
 * Se pueden sobrescribir o añadir textos sin Laravel (útil en tests unitarios):
 *   new DefaultHolidayTranslator(['la_merce' => 'La Mercè'], ':name (trasladado)')
 */
final class DefaultHolidayTranslator implements HolidayTranslator
{
    /**
     * @param array<string, string> $texts       code => texto (tiene prioridad sobre los enums)
     * @param string                $movedFormat Formato del texto trasladado (':name' = texto original)
     */
    public function __construct(
        private readonly array $texts = [],
        private readonly string $movedFormat = ':name (moved)',
    ) {
    }

    public function text(string $code, ?string $locale = null): ?string
    {
        return $this->texts[$code]
            ?? HolidayDay::tryFrom($code)?->label()
            ?? HolidayEaster::tryFrom($code)?->label();
    }

    public function moved(string $text, ?string $locale = null): string
    {
        return str_replace(':name', $text, $this->movedFormat);
    }
}
