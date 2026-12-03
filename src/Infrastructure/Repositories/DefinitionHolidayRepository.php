<?php

declare(strict_types=1);

namespace Thehouseofel\Holidays\Infrastructure\Repositories;

use Thehouseofel\Holidays\Domain\Contracts\HolidayRepository;
use Thehouseofel\Holidays\Domain\Definition\DefinitionRegistry;
use Thehouseofel\Holidays\Domain\Services\HolidayCalculator;
use Thehouseofel\Holidays\Infrastructure\Contracts\FlushableHolidayRepository;
use Thehouseofel\Holidays\Infrastructure\Support\CompiledHolidays;
use Thehouseofel\Holidays\Infrastructure\Support\SundayWarningReporter;

/**
 * Driver 'config': obtiene los festivos de las definiciones (Holiday::define).
 *
 * 1. Si el año está en el fichero compilado (holidays:cache) se lee de ahí.
 * 2. Si no, se calcula al vuelo y se memoriza durante el proceso.
 */
final class DefinitionHolidayRepository implements HolidayRepository, FlushableHolidayRepository
{
    /** @var array<string, array> */
    private array $memo = [];

    private ?int $registryVersion = null;

    public function __construct(
        private readonly DefinitionRegistry $registry,
        private readonly HolidayCalculator $calculator,
        private readonly CompiledHolidays $compiled,
        private readonly ?SundayWarningReporter $reporter = null,
    ) {
    }

    public function searchByCountryAndYear(string $country, int $year): array
    {
        if ($this->registryVersion !== $this->registry->version()) {
            $this->memo = [];
            $this->registryVersion = $this->registry->version();
        }

        return $this->memo["$country:$year"] ??= $this->load($country, $year);
    }

    public function regionOfCity(string $country, string $city): ?string
    {
        return $this->registry->getCountry($country)?->city($city)?->region;
    }

    public function flush(): void
    {
        $this->memo = [];
        $this->compiled->forget();
    }

    private function load(string $country, int $year): array
    {
        if ($this->compiled->covers($country, $year)) {
            return $this->compiled->holidays($country, $year);
        }

        $definition = $this->registry->getCountry($country);

        if ($definition === null) {
            return [];
        }

        $result = $this->calculator->calculate($definition, $year);
        $this->reporter?->reportOnRead($result->warnings);

        return $result->holidays;
    }
}
