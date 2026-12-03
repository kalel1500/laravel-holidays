<?php

declare(strict_types=1);

namespace Thehouseofel\Holidays\Infrastructure\Contracts;

interface FlushableHolidayRepository
{
    /**
     * Invalida la caché/memoria de festivos del repositorio.
     */
    public function flush(): void;
}
