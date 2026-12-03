<?php

declare(strict_types=1);

namespace Thehouseofel\Holidays\Domain\Definition;

use Thehouseofel\Holidays\Domain\Support\Dates;

final class CityDefinition extends ScopeDefinition
{
    public readonly string $key;
    public readonly ?string $region;

    public function __construct(
        string $key,
        ?string $region = null,
        ?array $fixed = null,
        ?array $easterHolidays = null,
        ?array $yearlyExceptions = null,
        bool $replace = false,
    ) {
        $this->key = Dates::normalizeKey($key);
        $this->region = $region === null ? null : Dates::normalizeKey($region);
        parent::__construct($fixed, $easterHolidays, $yearlyExceptions, $replace);
    }

    public function merge(self $other): self
    {
        [$fixed, $easter, $exceptions] = $this->mergedLists($other);

        return new self(
            $this->key,
            $other->replace ? $other->region : ($other->region ?? $this->region),
            $fixed === null ? null : array_values($fixed),
            $easter === null ? null : array_values($easter),
            $exceptions === null ? null : array_values($exceptions),
        );
    }

    public function withYearException(YearException $exception): self
    {
        return new self(
            $this->key,
            $this->region,
            $this->fixed === null ? null : array_values($this->fixed),
            $this->easterHolidays === null ? null : array_values($this->easterHolidays),
            $this->exceptionsWith($exception),
        );
    }
}
