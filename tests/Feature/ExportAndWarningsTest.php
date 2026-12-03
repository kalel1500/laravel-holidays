<?php

declare(strict_types=1);

namespace Thehouseofel\Holidays\Tests\Feature;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Thehouseofel\Holidays\Domain\Enums\HolidayDay;
use Thehouseofel\Holidays\Infrastructure\Events\SundayHolidaysDetected;
use Thehouseofel\Holidays\Infrastructure\Facades\Holiday;
use Thehouseofel\Holidays\Infrastructure\Facades\Holidays;
use Thehouseofel\Holidays\Infrastructure\Jobs\ExportHolidaysToDwhJob;
use Thehouseofel\Holidays\Infrastructure\Support\HolidayExporter;
use Thehouseofel\Holidays\Tests\TestCase;

class ExportAndWarningsTest extends TestCase
{
    private function csv(string $path): array
    {
        $handle = fopen($path, 'r');
        $rows = [];
        while (($row = fgetcsv($handle, null, ';', '"', '\\')) !== false) {
            $rows[] = $row;
        }
        fclose($handle);

        return $rows;
    }

    public function test_job_exports_current_and_next_year(): void
    {
        ExportHolidaysToDwhJob::dispatchSync();

        $path = config('holidays.export.path');
        $rows = $this->csv($path);

        $this->assertSame(['country', 'region', 'city', 'date', 'year', 'code', 'name', 'moved', 'custom_name'], $rows[0]);
        $this->assertSame(['es', 'all', 'all', '2026-01-01', '2026', 'new_year', 'Año Nuevo', '0', '0'], $rows[1]);
        $this->assertContains(['es', 'es-md', 'all', '2026-11-02', '2026', 'all_saints_day', 'Todos los Santos (trasladado)', '1', '0'], $rows);
        $this->assertContains(['es', 'es-ct', 'barcelona', '2027-09-24', '2027', 'la_merce', 'La Mercè', '0', '0'], $rows);
        $this->assertSame(['2026', '2027'], array_values(array_unique(array_column(array_slice($rows, 1), 4))));
        $this->assertFileDoesNotExist($path . '.tmp');
    }

    public function test_job_accepts_custom_path(): void
    {
        $path = $this->tempDir . DIRECTORY_SEPARATOR . 'dwh.csv';

        ExportHolidaysToDwhJob::dispatchSync($path);

        $this->assertFileExists($path);
    }

    public function test_export_reports_warnings_via_log_and_event(): void
    {
        Event::fake([SundayHolidaysDetected::class]);
        Log::spy();

        $compilation = $this->app->make(HolidayExporter::class)->export(years: [2028]);

        $this->assertTrue($compilation->hasWarnings());
        Event::assertDispatched(SundayHolidaysDetected::class, fn (SundayHolidaysDetected $e) => $e->context === 'export');
        Log::shouldHaveReceived('warning')->withArgs(fn (string $message) => str_contains($message, 'La Mercè'));
    }

    public function test_warnings_can_be_disabled(): void
    {
        $this->app['config']->set('holidays.warnings.enabled', false);
        $this->app->forgetInstance(\Thehouseofel\Holidays\Infrastructure\Support\SundayWarningReporter::class);
        $this->app->forgetInstance(HolidayExporter::class);
        Event::fake([SundayHolidaysDetected::class]);

        $this->app->make(HolidayExporter::class)->export(years: [2028]);

        Event::assertNotDispatched(SundayHolidaysDetected::class);
    }

    public function test_reading_a_future_year_reports_warnings_once_a_day(): void
    {
        Event::fake([SundayHolidaysDetected::class]);

        Holidays::for(city: 'bcn', year: 2028);
        Holidays::clearCache();
        Holidays::for(city: 'bcn', year: 2028);

        Event::assertDispatchedTimes(SundayHolidaysDetected::class, 1);
        Event::assertDispatched(SundayHolidaysDetected::class, fn (SundayHolidaysDetected $e) => $e->context === 'read');
    }

    public function test_reading_a_past_year_does_not_report(): void
    {
        Holiday::define(Holiday::country('es', national: Holiday::national(fixed: [
            Holiday::fixed(date: '06-15', code: 'sunday_2025', text: 'Domingo en 2025'),
        ])));
        Event::fake([SundayHolidaysDetected::class]);

        Holidays::for(country: 'es', year: 2025);

        Event::assertNotDispatched(SundayHolidaysDetected::class);
    }

    public function test_report_on_read_can_be_disabled(): void
    {
        $this->app['config']->set('holidays.warnings.report_on_read', false);
        $this->app->forgetInstance(\Thehouseofel\Holidays\Infrastructure\Support\SundayWarningReporter::class);
        $this->app->forgetInstance(\Thehouseofel\Holidays\Domain\Contracts\HolidayRepository::class);
        $this->app->forgetInstance(\Thehouseofel\Holidays\Domain\Services\HolidayFinder::class);
        $this->app->forgetInstance(\Thehouseofel\Holidays\Infrastructure\Support\HolidaysManager::class);
        Holidays::clearResolvedInstances();
        Event::fake([SundayHolidaysDetected::class]);

        Holidays::for(city: 'bcn', year: 2028);

        Event::assertNotDispatched(SundayHolidaysDetected::class);
    }

    public function test_resolved_exception_stops_warning(): void
    {
        Holiday::define(Holiday::addYearException(year: 2028, code: HolidayDay::laMerce, newDate: '2028-09-25'));
        Event::fake([SundayHolidaysDetected::class]);

        Holidays::for(city: 'bcn', year: 2028);

        Event::assertNotDispatched(SundayHolidaysDetected::class);
    }
}
