<?php

declare(strict_types=1);

namespace Thehouseofel\Holidays\Tests\Support;

use Thehouseofel\Holidays\Domain\Contracts\HolidayRepository;
use Thehouseofel\Holidays\Domain\Objects\ResolvedHoliday;

final class InMemoryHolidayRepository implements HolidayRepository
{
    public int $calls = 0;

    /**
     * @param ResolvedHoliday[] $holidays
     */
    public function __construct(private array $holidays = [])
    {
    }

    public function searchByCountryAndYear(string $country, int $year): array
    {
        $this->calls++;

        return array_values(array_filter(
            $this->holidays,
            fn (ResolvedHoliday $h) => $h->country === $country && $h->year === $year,
        ));
    }

    public function regionOfCity(string $country, string $city): ?string
    {
        foreach ($this->holidays as $h) {
            if ($h->country === $country && $h->city === $city && $h->region !== ResolvedHoliday::ALL) {
                return $h->region;
            }
        }

        return null;
    }
}
