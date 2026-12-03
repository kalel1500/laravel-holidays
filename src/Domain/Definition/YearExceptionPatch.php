<?php

declare(strict_types=1);

namespace Thehouseofel\Holidays\Domain\Definition;

use Thehouseofel\Holidays\Domain\Enums\HolidayScope;
use Thehouseofel\Holidays\Domain\Support\Dates;

/**
 * Excepción anual "suelta" (Holiday::addYearException) que se aplica sobre las
 * definiciones ya registradas sin tener que redefinir el país/región/ciudad.
 *
 * Si no se indica $scope y/o $name se busca automáticamente el nivel que define el code.
 */
final class YearExceptionPatch
{
    public readonly ?HolidayScope $scope;
    public readonly ?string $name;
    public readonly ?string $country;

    public function __construct(
        public readonly YearException $exception,
        HolidayScope|string|null $scope = null,
        ?string $name = null,
        ?string $country = null,
    ) {
        $this->scope = $scope === null ? null : HolidayScope::fromInput($scope);
        $this->name = $name === null ? null : Dates::normalizeKey($name);
        $this->country = $country === null ? null : Dates::normalizeKey($country);
    }
}
