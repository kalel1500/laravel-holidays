<?php

declare(strict_types=1);

namespace Thehouseofel\Holidays\Domain\Objects;

use Thehouseofel\Holidays\Domain\Contracts\HolidayTranslator;
use Thehouseofel\Holidays\Domain\Enums\HolidayScope;

/**
 * Festivo ya calculado para un año concreto (equivale a una fila de la tabla/CSV).
 * region/city valen 'all' cuando el festivo aplica a todo el nivel superior.
 *
 * - $moved:      festivo trasladado por una yearException (el texto lleva el sufijo "(trasladado)").
 * - $customName: el texto se definió explícitamente (text: ...) y no se traduce.
 *                Si es false, $name se puede regenerar en otro idioma a partir del code.
 */
final class ResolvedHoliday
{
    public const ALL = 'all';

    public function __construct(
        public readonly string $country,
        public readonly string $region,
        public readonly string $city,
        public readonly string $date,
        public readonly int $year,
        public readonly ?string $code,
        public readonly string $name,
        public readonly bool $moved = false,
        public readonly bool $customName = false,
    ) {
    }

    public function scope(): HolidayScope
    {
        return match (true) {
            $this->city !== self::ALL   => HolidayScope::city,
            $this->region !== self::ALL => HolidayScope::region,
            default                     => HolidayScope::country,
        };
    }

    /**
     * Devuelve el festivo con el nombre en el idioma indicado (null = idioma actual).
     * Se mantiene el nombre actual si es personalizado o si no hay traducción para su code.
     */
    public function translate(HolidayTranslator $translator, ?string $locale = null): self
    {
        if ($this->customName || $this->code === null) {
            return $this;
        }

        $text = $translator->text($this->code, $locale);

        if ($text === null) {
            return $this;
        }

        $name = $this->moved ? $translator->moved($text, $locale) : $text;

        return $name === $this->name ? $this : new self(
            $this->country, $this->region, $this->city, $this->date, $this->year,
            $this->code, $name, $this->moved, $this->customName,
        );
    }

    /**
     * @return array{country: string, region: string, city: string, date: string, year: int, code: ?string, name: string, moved: bool, custom_name: bool}
     */
    public function toArray(): array
    {
        return [
            'country'     => $this->country,
            'region'      => $this->region,
            'city'        => $this->city,
            'date'        => $this->date,
            'year'        => $this->year,
            'code'        => $this->code,
            'name'        => $this->name,
            'moved'       => $this->moved,
            'custom_name' => $this->customName,
        ];
    }

    public static function fromArray(array $data): self
    {
        $date = substr((string) $data['date'], 0, 10);

        return new self(
            country: strtolower((string) $data['country']),
            region: strtolower((string) ($data['region'] ?? self::ALL)),
            city: strtolower((string) ($data['city'] ?? self::ALL)),
            date: $date,
            year: (int) ($data['year'] ?? substr($date, 0, 4)),
            code: isset($data['code']) && $data['code'] !== '' ? (string) $data['code'] : null,
            name: (string) $data['name'],
            moved: (bool) ($data['moved'] ?? false),
            customName: (bool) ($data['custom_name'] ?? false),
        );
    }
}
