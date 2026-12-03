<?php

declare(strict_types=1);

namespace Thehouseofel\Holidays\Domain\Objects;

/**
 * Consulta ya normalizada (valores por defecto, alias y años resueltos).
 */
final class HolidayQuery
{
    /**
     * @param int[] $years
     */
    public function __construct(
        public readonly string $country,
        public readonly ?string $region,
        public readonly ?string $city,
        public readonly array $years,
    ) {
    }
}
