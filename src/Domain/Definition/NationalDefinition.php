<?php

declare(strict_types=1);

namespace Thehouseofel\Holidays\Domain\Definition;

final class NationalDefinition extends ScopeDefinition
{
    public function merge(self $other): self
    {
        [$fixed, $easter, $exceptions] = $this->mergedLists($other);

        return new self(
            $fixed === null ? null : array_values($fixed),
            $easter === null ? null : array_values($easter),
            $exceptions === null ? null : array_values($exceptions),
        );
    }

    public function withYearException(YearException $exception): self
    {
        return new self(
            $this->fixed === null ? null : array_values($this->fixed),
            $this->easterHolidays === null ? null : array_values($this->easterHolidays),
            $this->exceptionsWith($exception),
        );
    }
}
