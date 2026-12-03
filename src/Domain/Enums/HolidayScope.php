<?php

declare(strict_types=1);

namespace Thehouseofel\Holidays\Domain\Enums;

use Thehouseofel\Holidays\Domain\Exceptions\InvalidHolidayDefinition;

enum HolidayScope: string
{
    case country = 'country';
    case region  = 'region';
    case city    = 'city';

    public static function fromInput(self|string $scope): self
    {
        if ($scope instanceof self) {
            return $scope;
        }

        $normalized = strtolower(trim($scope));

        return match ($normalized) {
            'country', 'national' => self::country,
            'region'              => self::region,
            'city'                => self::city,
            default               => throw new InvalidHolidayDefinition(
                "Ámbito '$scope' no válido. Usa 'country', 'region' o 'city'."
            ),
        };
    }
}
