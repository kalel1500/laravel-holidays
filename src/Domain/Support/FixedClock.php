<?php

declare(strict_types=1);

namespace Thehouseofel\Holidays\Domain\Support;

use DateTimeImmutable;
use DateTimeInterface;
use Thehouseofel\Holidays\Domain\Contracts\Clock;

/**
 * Reloj congelado (útil en tests).
 */
final class FixedClock implements Clock
{
    private readonly DateTimeImmutable $now;

    public function __construct(DateTimeInterface|string $now)
    {
        $this->now = is_string($now) ? new DateTimeImmutable($now) : DateTimeImmutable::createFromInterface($now);
    }

    public function now(): DateTimeImmutable
    {
        return $this->now;
    }
}
