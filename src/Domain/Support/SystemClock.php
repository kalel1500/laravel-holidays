<?php

declare(strict_types=1);

namespace Thehouseofel\Holidays\Domain\Support;

use DateTimeImmutable;
use DateTimeZone;
use Thehouseofel\Holidays\Domain\Contracts\Clock;

final class SystemClock implements Clock
{
    public function __construct(private readonly string $timezone = 'UTC')
    {
    }

    public function now(): DateTimeImmutable
    {
        return new DateTimeImmutable('now', new DateTimeZone($this->timezone));
    }
}
