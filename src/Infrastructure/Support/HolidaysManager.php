<?php

declare(strict_types=1);

namespace Thehouseofel\Holidays\Infrastructure\Support;

use DateTimeInterface;
use Thehouseofel\Holidays\Domain\Contracts\HolidayRepository;
use Thehouseofel\Holidays\Domain\Objects\ResolvedHoliday;
use Thehouseofel\Holidays\Domain\Services\HolidayFinder;
use Thehouseofel\Holidays\Infrastructure\Contracts\FlushableHolidayRepository;

/**
 * Punto de entrada de la fachada `Holidays`.
 * La lógica vive en el dominio (HolidayFinder) y la caché en el repositorio configurado.
 */
class HolidaysManager
{
    public function __construct(
        private readonly HolidayFinder $finder,
        private readonly HolidayRepository $repository,
    ) {
    }

    /**
     * Festivos del año actual con los valores por defecto de la configuración.
     *
     * @return string[] Fechas 'Y-m-d'
     */
    public function get(): array
    {
        return $this->for();
    }

    /**
     * Ejemplos:
     * - Holidays::for()
     * - Holidays::for(year: 2025)
     * - Holidays::for(country: 'es', year: 2024)
     * - Holidays::for(region: 'de-bw', year: 2024)
     * - Holidays::for(city: 'bcn', year: 2025)
     * - Holidays::for(years: [2024, 2025])
     *
     * @param int[]|null $years
     * @return string[] Fechas 'Y-m-d'
     */
    public function for(
        ?string $country = null,
        ?int $year = null,
        ?array $years = null,
        ?string $region = null,
        ?string $city = null,
    ): array {
        return $this->finder->dates($this->finder->query($country, $year, $years, $region, $city));
    }

    /**
     * Igual que for() pero devuelve los festivos completos (fecha, code, nombre, nivel...).
     *
     * @param int[]|null $years
     * @return ResolvedHoliday[]
     */
    public function detailed(
        ?string $country = null,
        ?int $year = null,
        ?array $years = null,
        ?string $region = null,
        ?string $city = null,
    ): array {
        return $this->finder->find($this->finder->query($country, $year, $years, $region, $city));
    }

    /**
     * Comprueba si una fecha ('YYYY-MM-DD' o DateTimeInterface/Carbon) es festiva.
     */
    public function isHoliday(
        string|DateTimeInterface $date,
        ?string $country = null,
        ?string $region = null,
        ?string $city = null,
    ): bool {
        return $this->finder->isHoliday($date, $country, $region, $city);
    }

    /**
     * Invalida la caché de festivos (útil tras sincronizar la tabla desde el DWH).
     * Solo afecta a las claves de este paquete.
     */
    public function clearCache(): void
    {
        if ($this->repository instanceof FlushableHolidayRepository) {
            $this->repository->flush();
        }
    }
}
