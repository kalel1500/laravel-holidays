<?php

declare(strict_types=1);

namespace Thehouseofel\Holidays\Infrastructure\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class HolidaysManager
{
    /**
     * Alias habituales para mayor comodidad al consultar, manteniendo
     * los nombres completos estandarizados en la base de datos.
     */
    private const CITY_ALIASES = [
        'bcn' => 'barcelona',
        'mad' => 'madrid',
    ];

    /**
     * Obtiene los festivos del año actual usando la configuración por defecto.
     */
    public function get(): array
    {
        return $this->for();
    }

    /**
     * Consulta flexible de festivos por país, región, ciudad y año(s).
     *
     * Ejemplos:
     * - Holidays::for()
     * - Holidays::for(year: 2025)
     * - Holidays::for(country: 'es', year: 2024)
     * - Holidays::for(region: 'de-bw', year: 2024)
     * - Holidays::for(city: 'bcn', year: 2025)
     * - Holidays::for(years: [2024, 2025])
     */
    public function for(
        ?string $country = null,
        ?int $year = null,
        ?array $years = null,
        ?string $region = null,
        ?string $city = null,
    ): array {
        // Si no se especifica país, aplicamos los valores por defecto configurados
        if ($country === null) {
            $country = config('holidays.defaults.country', 'es');
            $region ??= config('holidays.defaults.region');
            $city ??= config('holidays.defaults.city');
        }

        $country = strtolower(trim($country));
        $region = $region ? strtolower(trim($region)) : null;
        $city = $this->normalizeCity($city);

        // Resolver años (prioridad: $years -> $year -> año actual según app.timezone)
        $targetYears = $years ?? ($year ? [$year] : [now(config('app.timezone'))->year]);
        $targetYears = array_unique(array_map('intval', $targetYears));
        sort($targetYears);

        $cacheKey = sprintf(
            'holidays_%s_%s_%s_%s',
            $country,
            $region ?? 'none',
            $city ?? 'none',
            implode('_', $targetYears)
        );

        return Cache::remember($cacheKey, now()->addHours(6), function () use ($country, $region, $city, $targetYears) {
            // Si nos pasan ciudad pero no región, averiguamos su región en la propia tabla
            if ($city && !$region) {
                $region = DB::table('holidays')
                    ->where('country', $country)
                    ->where('city', $city)
                    ->value('region');
            }

            $query = DB::table('holidays')
                ->where('country', $country)
                ->whereIn('year', $targetYears);

            if ($city) {
                // Jerarquía completa: Nacional + Autonómico de su región + Local de la ciudad
                $query->where(function ($q) use ($region, $city) {
                    $q->where(fn ($sub) => $sub->where('region', 'all')->where('city', 'all'))
                        ->orWhere('city', $city);

                    if ($region && $region !== 'all') {
                        $q->orWhere(fn ($sub) => $sub->where('region', $region)->where('city', 'all'));
                    }
                });
            } elseif ($region) {
                // Solo Nacional + Autonómico (sin festivos locales municipales)
                $query->where('city', 'all')
                    ->whereIn('region', ['all', $region]);
            }
            // Si no vienen ni $region ni $city, devuelve todos los festivos registrados del país

            return $query->orderBy('date')
                ->pluck('date')
                ->map(fn ($date) => substr((string) $date, 0, 10))
                ->unique()
                ->values()
                ->toArray();
        });
    }

    /**
     * Comprueba si una fecha concreta (string 'YYYY-MM-DD' o instancia Carbon) es festiva.
     */
    public function isHoliday(
        string|CarbonInterface $date,
        ?string $country = null,
        ?string $region = null,
        ?string $city = null,
    ): bool {
        $carbonDate = $date instanceof CarbonInterface
            ? $date
            : Carbon::parse($date, config('app.timezone'));

        $holidays = $this->for(
            country: $country,
            year: $carbonDate->year,
            region: $region,
            city: $city,
        );

        return in_array($carbonDate->format('Y-m-d'), $holidays, true);
    }

    /**
     * Limpia la caché de festivos (útil tras ejecutar el job diario de sincronización con DWH).
     */
    public function clearCache(): void
    {
        // Si usas Redis/Memcached con tags podrías usar tags, pero como el cacheKey incluye
        // los años, este método sirve como punto de extensión si necesitáis invalidación manual.
        Cache::flush();
    }

    private function normalizeCity(?string $city): ?string
    {
        if ($city === null || trim($city) === '') {
            return null;
        }

        $normalized = strtolower(trim($city));

        return self::CITY_ALIASES[$normalized] ?? $normalized;
    }
}
