<?php

declare(strict_types=1);

namespace Thehouseofel\Holidays\Domain\Definition;

use Thehouseofel\Holidays\Domain\Support\Dates;

final class RegionDefinition extends ScopeDefinition
{
    public readonly string $key;

    public function __construct(
        string $key,
        ?array $fixed = null,
        ?array $easterHolidays = null,
        ?array $yearlyExceptions = null,
        bool $replace = false,
    ) {
        $this->key = Dates::normalizeKey($key);
        parent::__construct($fixed, $easterHolidays, $yearlyExceptions, $replace);
    }

    public function merge(self $other): self
    {
        [$fixed, $easter, $exceptions] = $this->mergedLists($other);

        return new self(
            $this->key,
            $fixed === null ? null : array_values($fixed),
            $easter === null ? null : array_values($easter),
            $exceptions === null ? null : array_values($exceptions),
        );
    }

    public function withYearException(YearException $exception): self
    {
        return new self(
            $this->key,
            $this->fixed === null ? null : array_values($this->fixed),
            $this->easterHolidays === null ? null : array_values($this->easterHolidays),
            $this->exceptionsWith($exception),
        );
    }
}
