<?php

declare(strict_types=1);

namespace Thehouseofel\Holidays\Infrastructure\Console\Commands;

use Thehouseofel\Holidays\Domain\Services\HolidayCompiler;

class HolidaysCheckCommand extends HolidaysCommand
{
    protected $signature = 'holidays:check
        {--year=* : Años a revisar (por defecto los configurados en holidays.years)}
        {--country=* : Países a revisar (por defecto todos)}';

    protected $description = 'Revisa si hay festivos fijos que caen en domingo sin yearException (devuelve error si los hay)';

    public function handle(HolidayCompiler $compiler): int
    {
        $countries = array_values(array_filter((array) $this->option('country')));
        $compilation = $compiler->compile($this->yearsOption(), $countries === [] ? null : $countries);

        if (!$compilation->hasWarnings()) {
            $this->components->info('No hay festivos en domingo pendientes de revisar (años ' . implode(', ', $compilation->years) . ').');

            return self::SUCCESS;
        }

        $this->printWarnings($compilation->warnings);

        return self::FAILURE;
    }
}
