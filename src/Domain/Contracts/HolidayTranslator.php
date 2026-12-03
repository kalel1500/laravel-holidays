<?php

declare(strict_types=1);

namespace Thehouseofel\Holidays\Domain\Contracts;

/**
 * Textos de los festivos a partir de su "code".
 *
 * El dominio usa por defecto DefaultHolidayTranslator (inglés, sin container).
 * En Laravel se usa LaravelHolidayTranslator (ficheros lang del paquete o de la app).
 */
interface HolidayTranslator
{
    /**
     * Texto del festivo. Null si no hay traducción para ese code.
     *
     * @param string|null $locale Null = idioma actual.
     */
    public function text(string $code, ?string $locale = null): ?string;

    /**
     * Texto de un festivo trasladado ('Reyes' → 'Reyes (trasladado)').
     */
    public function moved(string $text, ?string $locale = null): string;
}
