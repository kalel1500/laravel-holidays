<?php

declare(strict_types=1);

namespace Thehouseofel\Holidays\Infrastructure\Support;

use Illuminate\Contracts\Translation\Translator;
use Thehouseofel\Holidays\Domain\Contracts\HolidayTranslator;
use Thehouseofel\Holidays\Domain\Support\DefaultHolidayTranslator;

/**
 * Textos de los festivos con las traducciones de Laravel:
 *   holidays::holidays.days.{code}  y  holidays::holidays.moved
 *
 * Se pueden sobrescribir/añadir publicando los ficheros (lang/vendor/holidays/{locale}/holidays.php).
 * Si no hay traducción (ni en el idioma actual ni en el de fallback) se usa el texto en inglés de los enums.
 */
final class LaravelHolidayTranslator implements HolidayTranslator
{
    public function __construct(
        private readonly Translator $translator,
        private readonly HolidayTranslator $fallback = new DefaultHolidayTranslator(),
        private readonly ?string $locale = null,
    ) {
    }

    public function text(string $code, ?string $locale = null): ?string
    {
        return $this->get('holidays::holidays.days.' . $code, [], $locale) ?? $this->fallback->text($code, $locale);
    }

    public function moved(string $text, ?string $locale = null): string
    {
        return $this->get('holidays::holidays.moved', ['name' => $text], $locale) ?? $this->fallback->moved($text, $locale);
    }

    private function get(string $key, array $replace, ?string $locale): ?string
    {
        $value = $this->translator->get($key, $replace, $locale ?? $this->locale);

        return is_string($value) && $value !== $key ? $value : null;
    }
}
