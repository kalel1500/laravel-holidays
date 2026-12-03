<?php

declare(strict_types=1);

namespace Thehouseofel\Holidays\Domain;

use Thehouseofel\Holidays\Domain\Support\Dates;

/**
 * Configuración que necesita el dominio, como objeto inmutable.
 *
 * - En tests unitarios: `new HolidaySettings()` (valores por defecto) o con named args
 *   para sobrescribir solo lo necesario: `new HolidaySettings(defaultCity: 'barcelona')`.
 * - En Laravel: el ServiceProvider lo construye con `HolidaySettings::fromArray(config('holidays'))`.
 *
 * Así el dominio nunca llama a `config()` ni necesita el container.
 */
final class HolidaySettings
{
    public readonly string $defaultCountry;
    public readonly ?string $defaultRegion;
    public readonly ?string $defaultCity;

    /** @var array<string, string> */
    public readonly array $cityAliases;

    /** @var string[]|null */
    public readonly ?array $countries;

    /**
     * @param array<string, string> $cityAliases Alias de ciudades ('bcn' => 'barcelona').
     * @param int                   $yearsBefore Años anteriores al actual a compilar/exportar.
     * @param int                   $yearsAfter  Años posteriores al actual a compilar/exportar.
     * @param string[]|null         $countries   Países a compilar/exportar (null = todos los definidos).
     */
    public function __construct(
        string $defaultCountry = 'es',
        ?string $defaultRegion = null,
        ?string $defaultCity = null,
        array $cityAliases = [],
        public readonly int $yearsBefore = 0,
        public readonly int $yearsAfter = 1,
        ?array $countries = null,
    ) {
        $this->defaultCountry = Dates::normalizeKey($defaultCountry);
        $this->defaultRegion = self::nullableKey($defaultRegion);
        $this->defaultCity = self::nullableKey($defaultCity);
        $this->countries = $countries === null ? null : array_values(array_map(Dates::normalizeKey(...), $countries));

        $aliases = [];
        foreach ($cityAliases as $alias => $city) {
            $aliases[Dates::normalizeKey((string) $alias)] = Dates::normalizeKey((string) $city);
        }
        $this->cityAliases = $aliases;
    }

    /**
     * Construye los settings a partir del array de `config/holidays.php`.
     */
    public static function fromArray(array $config): self
    {
        return new self(
            defaultCountry: (string) ($config['defaults']['country'] ?? 'es'),
            defaultRegion: $config['defaults']['region'] ?? null,
            defaultCity: $config['defaults']['city'] ?? null,
            cityAliases: (array) ($config['city_aliases'] ?? []),
            yearsBefore: max(0, (int) ($config['years']['before'] ?? 0)),
            yearsAfter: max(0, (int) ($config['years']['after'] ?? 1)),
            countries: isset($config['countries']) ? (array) $config['countries'] : null,
        );
    }

    /**
     * @return int[]
     */
    public function yearsAround(int $currentYear): array
    {
        return range($currentYear - $this->yearsBefore, $currentYear + $this->yearsAfter);
    }

    public function resolveCity(?string $city): ?string
    {
        $city = self::nullableKey($city);

        return $city === null ? null : ($this->cityAliases[$city] ?? $city);
    }

    private static function nullableKey(?string $value): ?string
    {
        return $value === null || trim($value) === '' ? null : Dates::normalizeKey($value);
    }
}
