<?php

declare(strict_types=1);

namespace Thehouseofel\Holidays\Domain\Definition;

use Closure;
use Thehouseofel\Holidays\Domain\Enums\HolidayScope;
use Thehouseofel\Holidays\Domain\Exceptions\InvalidHolidayDefinition;

/**
 * Registro de definiciones de festivos.
 *
 * Orden de resolución (perezosa y memorizada):
 *   1. Definiciones por defecto (las del paquete).
 *   2. Definiciones del usuario (Holiday::define(Holiday::country(...))) en orden de registro.
 *   3. Excepciones sueltas (Holiday::addYearException(...)) en orden de registro.
 */
final class DefinitionRegistry
{
    /** @var array<int, Closure|CountryDefinition> */
    private array $defaults = [];

    /** @var CountryDefinition[] */
    private array $definitions = [];

    /** @var YearExceptionPatch[] */
    private array $patches = [];

    /** @var array<string, CountryDefinition>|null */
    private ?array $resolved = null;

    private int $version = 0;

    /**
     * @param Closure(): (CountryDefinition|CountryDefinition[])|CountryDefinition $definition
     */
    public function registerDefaults(Closure|CountryDefinition $definition): self
    {
        $this->defaults[] = $definition;
        $this->touch();

        return $this;
    }

    public function define(CountryDefinition|YearExceptionPatch ...$items): self
    {
        foreach ($items as $item) {
            if ($item instanceof YearExceptionPatch) {
                $this->patches[] = $item;
            } else {
                $this->definitions[] = $item;
            }
        }

        $this->touch();

        return $this;
    }

    /**
     * Elimina las definiciones del usuario (y opcionalmente las del paquete).
     */
    public function flush(bool $withDefaults = false): self
    {
        $this->definitions = [];
        $this->patches = [];

        if ($withDefaults) {
            $this->defaults = [];
        }

        $this->touch();

        return $this;
    }

    /**
     * @return array<string, CountryDefinition>
     */
    public function countries(): array
    {
        return $this->resolved ??= $this->resolve();
    }

    public function getCountry(string $code): ?CountryDefinition
    {
        return $this->countries()[strtolower(trim($code))] ?? null;
    }

    /**
     * Número que cambia cada vez que se modifican las definiciones (útil para invalidar memorias).
     */
    public function version(): int
    {
        return $this->version;
    }

    private function touch(): void
    {
        $this->resolved = null;
        $this->version++;
    }

    /**
     * @return array<string, CountryDefinition>
     */
    private function resolve(): array
    {
        $countries = [];

        $defaults = [];
        foreach ($this->defaults as $default) {
            $value = $default instanceof Closure ? $default() : $default;
            foreach (is_array($value) ? $value : [$value] as $definition) {
                if (!$definition instanceof CountryDefinition) {
                    throw new InvalidHolidayDefinition('Las definiciones por defecto deben devolver instancias de CountryDefinition.');
                }
                $defaults[] = $definition;
            }
        }

        foreach ([...$defaults, ...$this->definitions] as $definition) {
            $countries[$definition->code] = isset($countries[$definition->code])
                ? $countries[$definition->code]->merge($definition)
                : $definition;
        }

        foreach ($this->patches as $patch) {
            $countries = $this->applyPatch($countries, $patch);
        }

        return $countries;
    }

    /**
     * @param array<string, CountryDefinition> $countries
     * @return array<string, CountryDefinition>
     */
    private function applyPatch(array $countries, YearExceptionPatch $patch): array
    {
        [$countryCode, $scope, $key] = $this->locatePatchTarget($countries, $patch);

        $country = $countries[$countryCode] ?? new CountryDefinition($countryCode);
        $countries[$countryCode] = $country->withYearException($scope, $key, $patch->exception);

        return $countries;
    }

    /**
     * @param array<string, CountryDefinition> $countries
     * @return array{0: string, 1: HolidayScope, 2: string}
     */
    private function locatePatchTarget(array $countries, YearExceptionPatch $patch): array
    {
        $code = $patch->exception->code;
        $candidates = $patch->country !== null
            ? array_filter([$patch->country => $countries[$patch->country] ?? null])
            : $countries;

        // Ámbito y nombre explícitos
        if ($patch->scope !== null && $patch->name !== null) {
            return match ($patch->scope) {
                HolidayScope::country => [$patch->name, HolidayScope::country, $patch->name],
                HolidayScope::region  => [$this->countryOfRegion($candidates, $patch), HolidayScope::region, $patch->name],
                HolidayScope::city    => [$this->countryOfCity($candidates, $patch), HolidayScope::city, $patch->name],
            };
        }

        // Búsqueda automática del nivel que define el code
        $matches = [];
        foreach ($candidates as $country) {
            foreach ($country->locate($code, $patch->scope) as $match) {
                if ($patch->name === null || $patch->name === $match['key']) {
                    $matches[] = [$country->code, $match['scope'], $match['key']];
                }
            }
        }

        if (count($matches) === 1) {
            return $matches[0];
        }

        $where = sprintf('(año %d, code "%s")', $patch->exception->year, $code);

        if ($matches === []) {
            throw new InvalidHolidayDefinition(
                "No se ha encontrado ningún festivo definido con el code \"$code\" para aplicar addYearException $where. "
                . "Indica explícitamente 'for' y 'name'."
            );
        }

        $found = implode(', ', array_map(fn ($m) => "{$m[1]->value} '{$m[2]}' ({$m[0]})", $matches));
        throw new InvalidHolidayDefinition(
            "El code \"$code\" está definido en varios niveles [$found]. Indica 'for', 'name' y/o 'country' en addYearException $where."
        );
    }

    /**
     * @param array<string, CountryDefinition> $candidates
     */
    private function countryOfRegion(array $candidates, YearExceptionPatch $patch): string
    {
        foreach ($candidates as $country) {
            if ($country->region($patch->name) !== null) {
                return $country->code;
            }
        }

        if ($patch->country !== null) {
            return $patch->country;
        }

        // Códigos ISO 3166-2 ('es-ct' → 'es')
        if (preg_match('/^([a-z]{2,3})-/', (string) $patch->name, $m)) {
            return $m[1];
        }

        throw new InvalidHolidayDefinition("No se puede determinar el país de la región '$patch->name'. Indica 'country' en addYearException.");
    }

    /**
     * @param array<string, CountryDefinition> $candidates
     */
    private function countryOfCity(array $candidates, YearExceptionPatch $patch): string
    {
        $found = array_values(array_filter($candidates, fn (CountryDefinition $c) => $c->city($patch->name) !== null));

        if (count($found) === 1) {
            return $found[0]->code;
        }

        if ($found === []) {
            throw new InvalidHolidayDefinition("La ciudad '$patch->name' no está definida. Defínela con Holiday::city(...) antes de añadirle excepciones.");
        }

        throw new InvalidHolidayDefinition("La ciudad '$patch->name' existe en varios países. Indica 'country' en addYearException.");
    }
}
