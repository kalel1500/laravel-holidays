<?php

declare(strict_types=1);

namespace Thehouseofel\Holidays\Infrastructure\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Thehouseofel\Holidays\Domain\Objects\SundayHolidayWarning;

/**
 * Se dispara cuando se detectan festivos fijos que caen en domingo sin yearException.
 * Escúchalo para enviar un email, un mensaje a Slack, etc.
 */
class SundayHolidaysDetected
{
    use Dispatchable;

    /**
     * @param SundayHolidayWarning[] $warnings
     * @param string                 $context 'export', 'cache', 'check' o 'read'
     */
    public function __construct(
        public readonly array $warnings,
        public readonly string $context,
    ) {
    }
}
