<?php

declare(strict_types=1);

namespace Thehouseofel\Holidays\Tests\Feature;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Thehouseofel\Holidays\Domain\Enums\HolidayDay;
use Thehouseofel\Holidays\Infrastructure\Events\SundayHolidaysDetected;
use Thehouseofel\Holidays\Infrastructure\Facades\Holiday;
use Thehouseofel\Holidays\Infrastructure\Facades\Holidays;
use Thehouseofel\Holidays\Infrastructure\Support\CompiledHolidays;
use Thehouseofel\Holidays\Tests\TestCase;

class CommandsTest extends TestCase
{
    private function compiledPath(): string
    {
        return $this->app->make(CompiledHolidays::class)->path();
    }

    public function test_commands_are_registered_in_optimize(): void
    {
        if (!method_exists(ServiceProvider::class, 'optimizes')) {
            $this->markTestSkipped('optimizes() requiere Laravel >= 11.27');
        }

        $this->assertSame('holidays:cache', ServiceProvider::$optimizeCommands['holidays'] ?? null);
        $this->assertSame('holidays:clear', ServiceProvider::$optimizeClearCommands['holidays'] ?? null);
    }

    public function test_cache_writes_compiled_file(): void
    {
        $this->artisan('holidays:cache')
            ->expectsOutputToContain('Festivos cacheados correctamente')
            ->assertSuccessful();

        $this->assertFileExists($this->compiledPath());

        $data = require $this->compiledPath();
        $this->assertSame([2026, 2027], $data['years']);
        $this->assertSame(['es'], $data['countries']);
        $this->assertContains('2026-09-24', array_column($data['holidays']['es'][2026], 'date'));
    }

    public function test_cached_holidays_are_used_until_cleared(): void
    {
        $this->artisan('holidays:cache')->assertSuccessful();

        // Una definición posterior no afecta a los años cacheados (igual que config:cache)...
        Holiday::define(Holiday::addYearException(year: 2026, code: HolidayDay::laMerce, newDate: '2026-09-25'));
        $this->assertContains('2026-09-24', Holidays::for(city: 'bcn', year: 2026));

        // ...pero sí a los que no están en la caché
        Holiday::define(Holiday::addYearException(year: 2028, code: HolidayDay::laMerce, newDate: '2028-09-25'));
        $this->assertContains('2028-09-25', Holidays::for(city: 'bcn', year: 2028));

        $this->artisan('holidays:clear')
            ->expectsOutputToContain('Caché de festivos eliminada')
            ->assertSuccessful();

        $this->assertFileDoesNotExist($this->compiledPath());
        $this->assertContains('2026-09-25', Holidays::for(city: 'bcn', year: 2026));
    }

    public function test_cache_with_years_reports_warnings(): void
    {
        Event::fake([SundayHolidaysDetected::class]);

        $this->artisan('holidays:cache', ['--year' => [2028]])
            ->expectsOutputToContain('caen en domingo')
            ->assertSuccessful();

        Event::assertDispatched(SundayHolidaysDetected::class, fn (SundayHolidaysDetected $e) => $e->context === 'cache'
            && $e->warnings[0]->code === 'la_merce');
    }

    public function test_clear_without_file(): void
    {
        $this->artisan('holidays:clear')->assertSuccessful();
    }

    public function test_check_command(): void
    {
        $this->artisan('holidays:check', ['--year' => [2026]])
            ->expectsOutputToContain('No hay festivos en domingo')
            ->assertSuccessful();

        $this->artisan('holidays:check', ['--year' => [2028, 2029]])
            ->expectsOutputToContain('la_merce')
            ->expectsOutputToContain('sant_joan')
            ->assertFailed();

        $this->artisan('holidays:check', ['--year' => [2028], '--country' => ['pt']])->assertSuccessful();

        Holiday::define(Holiday::addYearException(year: 2028, code: HolidayDay::laMerce));
        $this->artisan('holidays:check', ['--year' => [2028]])->assertSuccessful();
    }

    public function test_export_command(): void
    {
        $path = $this->tempDir . DIRECTORY_SEPARATOR . 'custom.csv';

        $this->artisan('holidays:export', ['--path' => $path, '--year' => [2026]])
            ->expectsOutputToContain('festivos exportados')
            ->assertSuccessful();

        $lines = file($path, FILE_IGNORE_NEW_LINES);
        $this->assertSame('country;region;city;date;year;code;name;moved;custom_name', $lines[0]);
        $this->assertContains('es;all;all;2026-01-01;2026;new_year;"Año Nuevo";0;0', $lines);
    }

    public function test_export_uses_configured_locale(): void
    {
        $this->app['config']->set('holidays.export.locale', 'en');
        $this->app->forgetInstance(\Thehouseofel\Holidays\Infrastructure\Support\HolidayExporter::class);

        $this->artisan('holidays:export', ['--year' => [2026]])->assertSuccessful();

        $content = file_get_contents(config('holidays.export.path'));
        $this->assertStringContainsString("new_year;\"New Year's Day\";0;0", $content);
        $this->assertStringContainsString('all_saints_day;"All Saints\' Day (moved)";1;0', $content);
        $this->assertSame('es', app()->getLocale());
    }
}
