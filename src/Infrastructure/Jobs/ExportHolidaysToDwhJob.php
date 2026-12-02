<?php

declare(strict_types=1);

namespace Thehouseofel\Holidays\Infrastructure\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Thehouseofel\Holidays\Infrastructure\Support\HolidayExporter;

class ExportHolidaysToDwhJob implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new job instance.
     */
    public function __construct()
    {
        //
    }

    /**
     * Execute the job.
     */
    public function handle(HolidayExporter $exporter): void
    {
        $exporter->export();
    }

}