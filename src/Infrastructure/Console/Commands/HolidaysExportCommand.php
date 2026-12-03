<?php

declare(strict_types=1);

namespace Thehouseofel\Holidays\Infrastructure\Console\Commands;

use Thehouseofel\Holidays\Infrastructure\Support\HolidayExporter;

class HolidaysExportCommand extends HolidaysCommand
{
    protected $signature = 'holidays:export
        {--path= : Ruta del CSV (por defecto holidays.export.path)}
        {--year=* : Años a exportar (por defecto los configurados en holidays.years)}';

    protected $description = 'Exporta los festivos definidos a un CSV (para cargarlos en el DWH)';

    public function handle(HolidayExporter $exporter): int
    {
        $path = $this->option('path') ?: $exporter->path();
        $compilation = $exporter->export($path, $this->yearsOption());

        $this->printWarnings($compilation->warnings);

        $this->components->info(sprintf(
            '%d festivos exportados a [%s] (años %s).',
            count($compilation->holidays),
            $path,
            implode(', ', $compilation->years),
        ));

        return self::SUCCESS;
    }
}
