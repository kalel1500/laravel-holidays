<?php

declare(strict_types=1);

namespace Thehouseofel\Holidays\Infrastructure\Repositories\Eloquent;

use Thehouseofel\Holidays\Domain\Contracts\HolidayRepository;
use Thehouseofel\Holidays\Infrastructure\Models\Holiday;

class EloquentHolidayRepository implements HolidayRepository
{
    public function searchByYear(int $year): array
    {
        return Holiday::query()
            ->where('year', $year)
            ->pluck('date')
            ->map(fn ($fecha) => substr((string) $fecha, 0, 10)) // Asegura formato 'YYYY-MM-DD'
            ->toArray();
    }
}
