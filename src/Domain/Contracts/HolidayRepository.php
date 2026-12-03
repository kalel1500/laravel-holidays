<?php

declare(strict_types=1);

namespace Thehouseofel\Holidays\Domain\Contracts;

use Thehouseofel\Holidays\Domain\Objects\ResolvedHoliday;

interface HolidayRepository
{
    /**
     * Todos los festivos (nacionales, regionales y locales) de un país en un año.
     *
     * @return ResolvedHoliday[]
     */
    public function searchByCountryAndYear(string $country, int $year): array;

    /**
     * Región a la que pertenece una ciudad (null si no se conoce).
     *
     * Se usa cuando la ciudad no tiene festivos propios en el año consultado
     * y por tanto no se puede deducir su región a partir de las filas.
     */
    public function regionOfCity(string $country, string $city): ?string;
}
