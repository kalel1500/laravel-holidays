<?php

declare(strict_types=1);

namespace Thehouseofel\Holidays\Domain\Contracts;

use DateTimeImmutable;

interface Clock
{
    public function now(): DateTimeImmutable;
}
