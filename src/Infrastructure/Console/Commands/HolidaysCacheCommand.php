<?php

declare(strict_types=1);

namespace Thehouseofel\Holidays\Infrastructure\Console\Commands;

use Thehouseofel\Holidays\Domain\Services\HolidayCompiler;
use Thehouseofel\Holidays\Infrastructure\Support\CompiledHolidays;
use Thehouseofel\Holidays\Infrastructure\Support\HolidaysManager;
use Thehouseofel\Holidays\Infrastructure\Support\SundayWarningReporter;

class HolidaysCacheCommand extends HolidaysCommand
{
    protected $signature = 'holidays:cache {--year=* : Años a compilar (por defecto los configurados en holidays.years)}';

    protected $description = 'Compila los festivos definidos en un fichero de caché para no resolver las definiciones en cada petición';

    public function handle(
        HolidayCompiler $compiler,
        CompiledHolidays $compiled,
        HolidaysManager $manager,
        SundayWarningReporter $reporter,
    ): int {
        $compilation = $compiler->compile($this->yearsOption());
        $compiled->write($compilation);
        $manager->clearCache();

        $this->printWarnings($compilation->warnings);
        $reporter->report($compilation->warnings, 'cache');

        $this->components->info(sprintf(
            'Festivos cacheados correctamente (%d festivos, años %s).',
            count($compilation->holidays),
            implode(', ', $compilation->years),
        ));

        return self::SUCCESS;
    }
}
