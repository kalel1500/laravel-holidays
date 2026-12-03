<?php

declare(strict_types=1);

namespace Thehouseofel\Holidays\Infrastructure\Console\Commands;

use Thehouseofel\Holidays\Infrastructure\Support\CompiledHolidays;
use Thehouseofel\Holidays\Infrastructure\Support\HolidaysManager;

class HolidaysClearCommand extends HolidaysCommand
{
    protected $signature = 'holidays:clear';

    protected $description = 'Elimina el fichero de festivos cacheados e invalida la caché de consultas';

    public function handle(CompiledHolidays $compiled, HolidaysManager $manager): int
    {
        $compiled->delete();
        $manager->clearCache();

        $this->components->info('Caché de festivos eliminada correctamente.');

        return self::SUCCESS;
    }
}
