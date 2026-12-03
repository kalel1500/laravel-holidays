<?php

declare(strict_types=1);

namespace Thehouseofel\Holidays\Domain\Objects;

use Thehouseofel\Holidays\Domain\Enums\HolidayScope;

/**
 * Festivo ya calculado para un año concreto (equivale a una fila de la tabla/CSV).
 * region/city valen 'all' cuando el festivo aplica a todo el nivel superior.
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
     * @return array{country: string, region: string, city: string, date: string, year: int, code: ?string, name: string}
     */
    public function toArray(): array
    {
        return [
            'country' => $this->country,
            'region'  => $this->region,
            'city'    => $this->city,
            'date'    => $this->date,
            'year'    => $this->year,
            'code'    => $this->code,
            'name'    => $this->name,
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
        );
    }
}
