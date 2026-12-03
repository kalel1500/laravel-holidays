<?php

declare(strict_types=1);

namespace Thehouseofel\Holidays\Infrastructure\Console\Commands;

use Illuminate\Console\Command;
use Thehouseofel\Holidays\Domain\Objects\SundayHolidayWarning;

abstract class HolidaysCommand extends Command
{
    /**
     * @param SundayHolidayWarning[] $warnings
     */
    protected function printWarnings(array $warnings): void
    {
        if ($warnings === []) {
            return;
        }

        $this->components->warn(count($warnings) . ' festivo(s) caen en domingo sin yearException:');
        $this->table(
            ['Año', 'País', 'Nivel', 'Clave', 'Code', 'Fecha', 'Festivo'],
            array_map(fn (SundayHolidayWarning $w) => [
                $w->year, $w->country, $w->scope->value, $w->key, $w->code, $w->date, $w->text,
            ], $warnings),
        );
    }

    /**
     * @return int[]|null
     */
    protected function yearsOption(): ?array
    {
        $years = array_values(array_filter((array) $this->option('year'), fn ($y) => $y !== null && $y !== ''));

        return $years === [] ? null : array_map('intval', $years);
    }
}
