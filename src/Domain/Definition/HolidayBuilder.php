<?php

declare(strict_types=1);

namespace Thehouseofel\Holidays\Domain\Definition;

use Thehouseofel\Holidays\Domain\Definition\Concerns\BuildsHolidayDefinitions;

/**
 * Builder puro (sin container). Expone las mismas factorías que la fachada `Holiday`.
 */
final class HolidayBuilder
{
    use BuildsHolidayDefinitions;
}
