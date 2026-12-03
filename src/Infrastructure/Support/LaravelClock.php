<?php

declare(strict_types=1);

namespace Thehouseofel\Holidays\Infrastructure\Support;

use DateTimeImmutable;
use Illuminate\Support\Facades\Date;
use Thehouseofel\Holidays\Domain\Contracts\Clock;

/**
 * Reloj basado en Laravel (respeta app.timezone y Carbon::setTestNow()).
 */
final class LaravelClock implements Clock
{
    public function __construct(private readonly ?string $timezone = null)
    {
    }

    public function now(): DateTimeImmutable
    {
        return DateTimeImmutable::createFromInterface(Date::now($this->timezone));
    }
}
