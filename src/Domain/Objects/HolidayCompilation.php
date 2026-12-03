<?php

declare(strict_types=1);

namespace Thehouseofel\Holidays\Domain\Objects;

/**
 * Resultado de calcular los festivos de uno o varios países/años.
 * Es la única "fuente" tanto para el CSV del DWH como para la caché compilada.
 */
final class HolidayCompilation
{
    /**
     * @param ResolvedHoliday[]      $holidays
     * @param SundayHolidayWarning[] $warnings
     * @param int[]                  $years
     * @param string[]               $countries
     */
    public function __construct(
        public readonly array $holidays = [],
        public readonly array $warnings = [],
        public readonly array $years = [],
        public readonly array $countries = [],
    ) {
    }

    public function merge(self $other): self
    {
        $years = array_values(array_unique([...$this->years, ...$other->years]));
        sort($years);

        return new self(
            [...$this->holidays, ...$other->holidays],
            [...$this->warnings, ...$other->warnings],
            $years,
            array_values(array_unique([...$this->countries, ...$other->countries])),
        );
    }

    public function hasWarnings(): bool
    {
        return $this->warnings !== [];
    }

    /**
     * @return ResolvedHoliday[]
     */
    public function holidaysFor(string $country, int $year): array
    {
        return array_values(array_filter(
            $this->holidays,
            fn (ResolvedHoliday $h) => $h->country === $country && $h->year === $year,
        ));
    }
}
