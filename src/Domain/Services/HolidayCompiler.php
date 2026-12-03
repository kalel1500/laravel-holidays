<?php

declare(strict_types=1);

namespace Thehouseofel\Holidays\Domain\Services;

use Thehouseofel\Holidays\Domain\Contracts\Clock;
use Thehouseofel\Holidays\Domain\Definition\DefinitionRegistry;
use Thehouseofel\Holidays\Domain\HolidaySettings;
use Thehouseofel\Holidays\Domain\Objects\HolidayCompilation;
use Thehouseofel\Holidays\Domain\Support\Dates;

/**
 * Compila las definiciones registradas para varios países y años.
 * Lo usan tanto el export al DWH (CSV) como `holidays:cache` (fichero PHP).
 */
final class HolidayCompiler
{
    public function __construct(
        private readonly DefinitionRegistry $registry,
        private readonly HolidayCalculator $calculator,
        private readonly HolidaySettings $settings,
        private readonly Clock $clock,
    ) {
    }

    /**
     * @param int[]|null    $years     Null = años configurados alrededor del año actual.
     * @param string[]|null $countries Null = países configurados o, si no hay, todos los definidos.
     */
    public function compile(?array $years = null, ?array $countries = null): HolidayCompilation
    {
        $years ??= $this->defaultYears();
        $years = array_values(array_unique(array_map('intval', $years)));
        sort($years);

        $compilation = new HolidayCompilation(years: $years);

        foreach ($this->countries($countries) as $country) {
            foreach ($years as $year) {
                $compilation = $compilation->merge($this->calculator->calculate($country, $year));
            }
        }

        return $compilation;
    }

    /**
     * @return int[]
     */
    public function defaultYears(): array
    {
        return $this->settings->yearsAround((int) $this->clock->now()->format('Y'));
    }

    /**
     * @param string[]|null $filter
     * @return \Thehouseofel\Holidays\Domain\Definition\CountryDefinition[]
     */
    private function countries(?array $filter): array
    {
        $defined = $this->registry->countries();
        $filter ??= $this->settings->countries;

        if ($filter === null) {
            return array_values($defined);
        }

        $result = [];
        foreach ($filter as $code) {
            $code = Dates::normalizeKey($code);
            if (isset($defined[$code])) {
                $result[] = $defined[$code];
            }
        }

        return $result;
    }
}
