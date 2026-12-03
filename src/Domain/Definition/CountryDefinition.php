<?php

declare(strict_types=1);

namespace Thehouseofel\Holidays\Domain\Definition;

use Thehouseofel\Holidays\Domain\Enums\HolidayScope;
use Thehouseofel\Holidays\Domain\Exceptions\InvalidHolidayDefinition;
use Thehouseofel\Holidays\Domain\Support\Dates;

final class CountryDefinition
{
    public readonly string $code;
    public readonly NationalDefinition $national;

    /** @var array<string, RegionDefinition> */
    public readonly array $regions;

    /** @var array<string, CityDefinition> */
    public readonly array $cities;

    /**
     * @param RegionDefinition[] $regions
     * @param CityDefinition[]   $cities
     */
    public function __construct(
        string $code,
        ?NationalDefinition $national = null,
        array $regions = [],
        array $cities = [],
        public readonly bool $replace = false,
    ) {
        $this->code = Dates::normalizeKey($code);
        $this->national = $national ?? new NationalDefinition();
        $this->regions = self::mergeByKey([], $regions, RegionDefinition::class);
        $this->cities = self::mergeByKey([], $cities, CityDefinition::class);
    }

    public function region(?string $key): ?RegionDefinition
    {
        return $key === null ? null : ($this->regions[strtolower(trim($key))] ?? null);
    }

    public function city(?string $key): ?CityDefinition
    {
        return $key === null ? null : ($this->cities[strtolower(trim($key))] ?? null);
    }

    public function merge(self $other): self
    {
        if ($other->replace) {
            return new self($other->code, $other->national, $other->regions, $other->cities);
        }

        return new self(
            $this->code,
            $this->national->merge($other->national),
            self::mergeByKey($this->regions, $other->regions, RegionDefinition::class),
            self::mergeByKey($this->cities, $other->cities, CityDefinition::class),
        );
    }

    /**
     * Añade una excepción anual al nivel indicado (creándolo si no existía).
     */
    public function withYearException(HolidayScope $scope, string $key, YearException $exception): self
    {
        $key = Dates::normalizeKey($key);
        $regions = $this->regions;
        $cities = $this->cities;
        $national = $this->national;

        switch ($scope) {
            case HolidayScope::country:
                $national = $national->withYearException($exception);
                break;
            case HolidayScope::region:
                $regions[$key] = ($regions[$key] ?? new RegionDefinition($key))->withYearException($exception);
                break;
            case HolidayScope::city:
                if (!isset($cities[$key])) {
                    throw new InvalidHolidayDefinition("La ciudad '$key' no está definida en el país '$this->code'.");
                }
                $cities[$key] = $cities[$key]->withYearException($exception);
                break;
        }

        return new self($this->code, $national, $regions, $cities);
    }

    /**
     * Busca en qué niveles de este país se define un festivo con el code indicado.
     *
     * @return array<int, array{scope: HolidayScope, key: string}>
     */
    public function locate(string $code, ?HolidayScope $scope = null): array
    {
        $found = [];

        if (($scope === null || $scope === HolidayScope::country) && $this->national->definesCode($code)) {
            $found[] = ['scope' => HolidayScope::country, 'key' => $this->code];
        }

        if ($scope === null || $scope === HolidayScope::region) {
            foreach ($this->regions as $region) {
                if ($region->definesCode($code)) {
                    $found[] = ['scope' => HolidayScope::region, 'key' => $region->key];
                }
            }
        }

        if ($scope === null || $scope === HolidayScope::city) {
            foreach ($this->cities as $city) {
                if ($city->definesCode($code)) {
                    $found[] = ['scope' => HolidayScope::city, 'key' => $city->key];
                }
            }
        }

        return $found;
    }

    /**
     * @template T of RegionDefinition|CityDefinition
     * @param array<string, T> $base
     * @param T[]              $items
     * @param class-string<T>  $class
     * @return array<string, T>
     */
    private static function mergeByKey(array $base, array $items, string $class): array
    {
        foreach ($items as $item) {
            if (!$item instanceof $class) {
                $type = get_debug_type($item);
                throw new InvalidHolidayDefinition("Se esperaba una instancia de $class y se ha recibido $type.");
            }

            $base[$item->key] = isset($base[$item->key]) ? $base[$item->key]->merge($item) : $item;
        }

        return $base;
    }
}
