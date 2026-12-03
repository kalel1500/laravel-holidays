<?php

declare(strict_types=1);

namespace Thehouseofel\Holidays\Infrastructure\Repositories;

use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Thehouseofel\Holidays\Domain\Contracts\HolidayRepository;
use Thehouseofel\Holidays\Domain\Objects\ResolvedHoliday;
use Thehouseofel\Holidays\Infrastructure\Contracts\FlushableHolidayRepository;

/**
 * Decorador que cachea (Cache::remember) los festivos de cada país/año.
 *
 * Para invalidar sin vaciar toda la caché de la app se usa una "generación": la clave
 * incluye un contador que se incrementa en flush(), dejando huérfanas las claves antiguas.
 */
final class CachedHolidayRepository implements HolidayRepository, FlushableHolidayRepository
{
    public function __construct(
        private readonly HolidayRepository $inner,
        private readonly CacheRepository $cache,
        private readonly int $ttl,
        private readonly string $prefix = 'holidays',
    ) {
    }

    public function searchByCountryAndYear(string $country, int $year): array
    {
        $key = sprintf('%s:%d:%s:%d', $this->prefix, $this->generation(), $country, $year);

        $rows = $this->cache->remember(
            $key,
            $this->ttl,
            fn () => array_map(
                fn (ResolvedHoliday $holiday) => $holiday->toArray(),
                $this->inner->searchByCountryAndYear($country, $year),
            ),
        );

        return array_map(fn (array $row) => ResolvedHoliday::fromArray($row), $rows);
    }

    public function regionOfCity(string $country, string $city): ?string
    {
        $key = sprintf('%s:%d:%s:city-region:%s', $this->prefix, $this->generation(), $country, $city);

        // Se cachea '' para no repetir la consulta cuando la ciudad no tiene región conocida.
        $region = $this->cache->remember($key, $this->ttl, fn () => $this->inner->regionOfCity($country, $city) ?? '');

        return $region === '' ? null : $region;
    }

    public function flush(): void
    {
        $this->cache->forever($this->generationKey(), $this->generation() + 1);
    }

    private function generation(): int
    {
        return (int) $this->cache->get($this->generationKey(), 0);
    }

    private function generationKey(): string
    {
        return $this->prefix . ':generation';
    }
}
