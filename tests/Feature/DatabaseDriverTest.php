<?php

declare(strict_types=1);

namespace Thehouseofel\Holidays\Tests\Feature;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Orchestra\Testbench\Attributes\DefineEnvironment;
use Thehouseofel\Holidays\Domain\Contracts\HolidayRepository;
use Thehouseofel\Holidays\Infrastructure\Facades\Holidays;
use Thehouseofel\Holidays\Infrastructure\Repositories\CachedHolidayRepository;
use Thehouseofel\Holidays\Infrastructure\Repositories\Eloquent\EloquentHolidayRepository;
use Thehouseofel\Holidays\Infrastructure\Support\HolidayExporter;
use Thehouseofel\Holidays\Tests\TestCase;

#[DefineEnvironment('useDatabaseDriver')]
class DatabaseDriverTest extends TestCase
{
    protected function defineDatabaseMigrations(): void
    {
        $this->loadMigrationsFrom(dirname(__DIR__, 2) . '/database/migrations');
    }

    private function insert(string $region, string $city, string $date, string $name, ?string $code = null): void
    {
        DB::table('holidays')->insert([
            'country' => 'es', 'region' => $region, 'city' => $city, 'date' => $date,
            'year' => (int) substr($date, 0, 4), 'code' => $code, 'name' => $name,
        ]);
    }

    private function seedHolidays(): void
    {
        $this->insert('all', 'all', '2026-01-01', 'Año Nuevo', 'new_year');
        $this->insert('es-ct', 'all', '2026-06-24', 'Sant Joan');
        $this->insert('es-ct', 'barcelona', '2026-09-24', 'La Mercè', 'la_merce');
        $this->insert('es-md', 'all', '2026-05-02', 'Madrid');
    }

    public function test_repository_binding(): void
    {
        $this->assertInstanceOf(CachedHolidayRepository::class, $this->app->make(HolidayRepository::class));
    }

    public function test_reads_holidays_from_database(): void
    {
        $this->seedHolidays();

        $this->assertSame(['2026-01-01'], Holidays::get());
        $this->assertSame(['2026-01-01', '2026-06-24', '2026-09-24'], Holidays::for(city: 'bcn'));
        $this->assertSame(['2026-01-01', '2026-05-02'], Holidays::for(region: 'es-md', year: 2026));
        $this->assertSame([], Holidays::for(year: 2027));

        $detailed = Holidays::detailed(city: 'barcelona');
        $this->assertSame('la_merce', $detailed[2]->code);
        $this->assertNull($detailed[1]->code);
    }

    public function test_results_are_cached_until_cleared(): void
    {
        $this->seedHolidays();
        Cache::put('other-app-key', 'keep-me');

        $this->assertSame(['2026-01-01'], Holidays::get());

        $this->insert('all', 'all', '2026-12-25', 'Navidad');
        $this->assertSame(['2026-01-01'], Holidays::get());

        Holidays::clearCache();

        $this->assertSame(['2026-01-01', '2026-12-25'], Holidays::get());
        $this->assertSame('keep-me', Cache::get('other-app-key'));
    }

    public function test_holidays_clear_command_invalidates_cache(): void
    {
        $this->seedHolidays();
        Holidays::get();
        $this->insert('all', 'all', '2026-12-25', 'Navidad');

        $this->artisan('holidays:clear')->assertSuccessful();

        $this->assertContains('2026-12-25', Holidays::get());
    }

    public function test_city_without_local_holidays_in_year_inherits_region_from_other_years(): void
    {
        $this->seedHolidays();
        $this->insert('es-ct', 'all', '2027-06-24', 'Sant Joan');

        $this->assertSame(['2027-06-24'], Holidays::for(city: 'barcelona', year: 2027));
    }

    public function test_database_names_are_translated_by_code_unless_custom(): void
    {
        DB::table('holidays')->insert([
            ['country' => 'es', 'region' => 'all', 'city' => 'all', 'date' => '2026-01-01', 'year' => 2026, 'code' => 'new_year', 'name' => 'Año Nuevo', 'moved' => false, 'custom_name' => false],
            ['country' => 'es', 'region' => 'all', 'city' => 'all', 'date' => '2026-01-07', 'year' => 2026, 'code' => 'three_kings_day', 'name' => 'Reyes (trasladado)', 'moved' => true, 'custom_name' => false],
            ['country' => 'es', 'region' => 'all', 'city' => 'all', 'date' => '2026-03-03', 'year' => 2026, 'code' => 'christmas_day', 'name' => 'Propio', 'moved' => false, 'custom_name' => true],
            ['country' => 'es', 'region' => 'all', 'city' => 'all', 'date' => '2026-04-04', 'year' => 2026, 'code' => 'unknown', 'name' => 'Fiesta', 'moved' => false, 'custom_name' => false],
        ]);

        app()->setLocale('en');

        $this->assertSame(
            ["New Year's Day", 'Epiphany (moved)', 'Propio', 'Fiesta'],
            array_map(fn ($h) => $h->name, Holidays::detailed(country: 'es')),
        );
    }

    public function test_cache_can_be_disabled(): void
    {
        $this->app['config']->set('holidays.cache.enabled', false);
        $this->app->forgetInstance(HolidayRepository::class);

        $this->assertInstanceOf(EloquentHolidayRepository::class, $this->app->make(HolidayRepository::class));
    }

    public function test_exported_csv_loaded_in_database_matches_config_driver(): void
    {
        $compilation = $this->app->make(HolidayExporter::class)->export();

        // Simula la carga del DWH → tabla local
        $handle = fopen(config('holidays.export.path'), 'r');
        $header = fgetcsv($handle, null, ';', '"', '\\');
        while (($row = fgetcsv($handle, null, ';', '"', '\\')) !== false) {
            DB::table('holidays')->insert(array_combine($header, $row));
        }
        fclose($handle);

        $this->assertSame(count($compilation->holidays), DB::table('holidays')->count());

        $config = new \Thehouseofel\Holidays\Domain\Services\HolidayFinder(
            new \Thehouseofel\Holidays\Tests\Support\InMemoryHolidayRepository($compilation->holidays),
            $this->app->make(\Thehouseofel\Holidays\Domain\HolidaySettings::class),
            $this->app->make(\Thehouseofel\Holidays\Domain\Contracts\Clock::class),
        );

        foreach ([['city' => 'bcn'], ['region' => 'es-md'], ['country' => 'es'], ['region' => 'es-ct', 'years' => [2026, 2027]]] as $args) {
            $this->assertSame($config->dates($config->query(...$args)), Holidays::for(...$args), json_encode($args));
        }
    }
}
