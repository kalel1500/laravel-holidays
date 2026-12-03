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
     * @param string|null $path Null = config('holidays.export.path')
     */
    public function __construct(public readonly ?string $path = null)
    {
    }

    public function handle(HolidayExporter $exporter): void
    {
        $exporter->export($this->path);
    }
}
