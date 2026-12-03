<?php

declare(strict_types=1);

namespace Thehouseofel\Holidays\Infrastructure\Repositories\Eloquent;

use Thehouseofel\Holidays\Domain\Contracts\HolidayRepository;
use Thehouseofel\Holidays\Domain\Objects\ResolvedHoliday;
use Thehouseofel\Holidays\Infrastructure\Models\Holiday;

class EloquentHolidayRepository implements HolidayRepository
{
    public function searchByCountryAndYear(string $country, int $year): array
    {
        return Holiday::query()
            ->where('country', $country)
            ->where('year', $year)
            ->orderBy('date')
            ->get(['country', 'region', 'city', 'date', 'year', 'code', 'name', 'moved', 'custom_name'])
            ->map(fn (Holiday $holiday) => ResolvedHoliday::fromArray($holiday->getAttributes()))
            ->all();
    }

    public function regionOfCity(string $country, string $city): ?string
    {
        $region = Holiday::query()
            ->where('country', $country)
            ->where('city', $city)
            ->where('region', '!=', ResolvedHoliday::ALL)
            ->orderByDesc('year')
            ->value('region');

        return $region === null ? null : (string) $region;
    }
}
