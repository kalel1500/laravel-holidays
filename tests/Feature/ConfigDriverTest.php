<?php

declare(strict_types=1);

namespace Thehouseofel\Holidays\Tests\Feature;

use Illuminate\Support\Carbon;
use InvalidArgumentException;
use Orchestra\Testbench\Attributes\DefineEnvironment;
use Thehouseofel\Holidays\Domain\Contracts\HolidayRepository;
use Thehouseofel\Holidays\Domain\Definition\DefinitionRegistry;
use Thehouseofel\Holidays\Domain\Enums\HolidayDay;
use Thehouseofel\Holidays\Domain\Enums\HolidayEaster;
use Thehouseofel\Holidays\Domain\Exceptions\InvalidHolidayDefinition;
use Thehouseofel\Holidays\Domain\HolidaySettings;
use Thehouseofel\Holidays\Domain\Objects\ResolvedHoliday;
use Thehouseofel\Holidays\Infrastructure\Facades\Holiday;
use Thehouseofel\Holidays\Infrastructure\Facades\Holidays;
use Thehouseofel\Holidays\Infrastructure\Repositories\DefinitionHolidayRepository;
use Thehouseofel\Holidays\Tests\TestCase;

class ConfigDriverTest extends TestCase
{
    public function test_container_bindings(): void
    {
        $this->assertInstanceOf(DefinitionHolidayRepository::class, $this->app->make(HolidayRepository::class));
        $this->assertSame($this->app->make(DefinitionRegistry::class), $this->app->make('thehouseofel.holiday'));
        $this->assertSame('es', $this->app->make(HolidaySettings::class)->defaultCountry);
    }

    public function test_get_returns_national_holidays_of_current_year(): void
    {
        $this->assertSame([
            '2026-01-01', '2026-01-06', '2026-04-03', '2026-05-01', '2026-08-15', '2026-10-12', '2026-12-08', '2026-12-25',
        ], Holidays::get());
    }

    #[DefineEnvironment('useBarcelonaDefaults')]
    public function test_get_uses_configured_defaults(): void
    {
        $this->assertContains('2026-09-24', Holidays::get());
        $this->assertContains('2025-09-24', Holidays::for(year: 2025));
        $this->assertNotContains('2026-09-24', Holidays::for(country: 'es', year: 2026));
    }

    public function test_current_year_uses_app_timezone(): void
    {
        // 31/12 23:30 UTC ya es 1/1 en Europe/Madrid
        Carbon::setTestNow(Carbon::parse('2026-12-31 23:30:00', 'UTC'));

        $this->assertContains('2027-01-01', Holidays::get());
    }

    public function test_city_without_own_holidays_gets_region_holidays(): void
    {
        Holiday::define(Holiday::country('es', cities: [Holiday::city('girona', region: 'es-ct')]));

        $this->assertSame(Holidays::for(region: 'es-ct', year: 2026), Holidays::for(city: 'girona', year: 2026));
        $this->assertContains('2026-09-11', Holidays::for(city: 'girona', year: 2026));
    }

    public function test_for_examples(): void
    {
        $this->assertContains('2025-04-18', Holidays::for(year: 2025));
        $this->assertContains('2024-03-29', Holidays::for(country: 'es', year: 2024));
        $this->assertContains('2025-06-09', Holidays::for(city: 'bcn', year: 2025));
        $this->assertSame([], Holidays::for(region: 'de-bw', year: 2024));
        $both = Holidays::for(years: [2025, 2024]);
        $this->assertSame('2024-01-01', $both[0]);
        $this->assertContains('2025-12-25', $both);
        $this->assertSame(count(Holidays::for(year: 2024)) + count(Holidays::for(year: 2025)), count($both));
    }

    public function test_detailed_and_is_holiday(): void
    {
        $holidays = Holidays::detailed(city: 'barcelona', year: 2026);

        $this->assertContainsOnlyInstancesOf(ResolvedHoliday::class, $holidays);
        $merce = array_values(array_filter($holidays, fn ($h) => $h->code === 'la_merce'))[0];
        $this->assertSame('La Mercè', $merce->name);
        $this->assertSame('es-ct', $merce->region);

        $this->assertTrue(Holidays::isHoliday('2026-09-24', city: 'bcn'));
        $this->assertTrue(Holidays::isHoliday(Carbon::parse('2026-12-25 10:00')));
        $this->assertFalse(Holidays::isHoliday('2026-09-24'));
    }

    public function test_names_follow_the_current_locale(): void
    {
        $name = fn (string $code, int $year = 2026, ?string $region = null) => array_values(array_filter(
            Holidays::detailed(region: $region, year: $year, country: 'es'),
            fn ($h) => $h->code === $code,
        ))[0]->name;

        $this->assertSame('Año Nuevo', $name('new_year'));
        $this->assertSame('Todos los Santos (trasladado)', $name('all_saints_day', region: 'es-md'));

        app()->setLocale('en');
        $this->assertSame("New Year's Day", $name('new_year'));
        $this->assertSame("All Saints' Day (moved)", $name('all_saints_day', region: 'es-md'));

        // Idioma sin ficheros lang → fallback de Laravel (en) / texto de los enums
        app()->setLocale('fr');
        $this->assertSame("New Year's Day", $name('new_year'));
    }

    public function test_names_use_fixed_locale_from_config(): void
    {
        $this->app['config']->set('holidays.locale', 'en');
        $this->app->forgetInstance(\Thehouseofel\Holidays\Domain\Contracts\HolidayTranslator::class);
        $this->app->forgetInstance(\Thehouseofel\Holidays\Domain\Services\HolidayFinder::class);
        $this->app->forgetInstance(\Thehouseofel\Holidays\Infrastructure\Support\HolidaysManager::class);
        Holidays::clearResolvedInstances();

        $this->assertSame("New Year's Day", Holidays::detailed(country: 'es')[0]->name);
    }

    public function test_app_can_override_and_add_translations(): void
    {
        // Equivale a publicar lang/vendor/holidays/es/holidays.php
        app('translator')->addLines([
            'holidays.days.la_merce'    => 'Festes de la Mercè',
            'holidays.days.sant_narcis' => 'Sant Narcís',
            'holidays.moved'            => ':name (traslladat)',
        ], 'es', 'holidays');

        Holiday::define(Holiday::country('es', cities: [
            Holiday::city('girona', 'es-ct', fixed: [Holiday::fixed('10-29', 'sant_narcis')]),
            Holiday::city('barcelona', yearly_exceptions: [Holiday::yearException(2028, HolidayDay::laMerce, '2028-09-25')]),
        ]));

        $names = fn (string $city, int $year) => array_column(array_map(fn ($h) => $h->toArray(), Holidays::detailed(city: $city, year: $year)), 'name', 'date');

        $this->assertSame('Sant Narcís', $names('girona', 2026)['2026-10-29']);
        $this->assertSame('Festes de la Mercè', $names('barcelona', 2026)['2026-09-24']);
        $this->assertSame('Festes de la Mercè (traslladat)', $names('barcelona', 2028)['2028-09-25']);
    }

    public function test_compiled_cache_is_translated_at_read_time(): void
    {
        $this->artisan('holidays:cache')->assertSuccessful();

        app()->setLocale('en');

        $this->assertSame("New Year's Day", Holidays::detailed(country: 'es')[0]->name);
    }

    public function test_user_can_define_holidays_with_the_facade(): void
    {
        Holiday::define(
            Holiday::country(
                country: 'es',
                national: Holiday::national(yearly_exceptions: [
                    Holiday::yearException(year: 2030, code: HolidayDay::threeKingsDay, newDate: '2030-01-07', text: 'Reyes (trasladado)'),
                ]),
                regions: [
                    Holiday::region(key: 'es-ct', yearly_exceptions: [
                        Holiday::yearException(year: 2029, code: HolidayDay::santJoan, newDate: '2029-06-25', text: 'San Juan (trasladado)'),
                    ]),
                ],
                cities: [
                    Holiday::city(
                        key: 'girona',
                        region: 'es-ct',
                        fixed: [Holiday::fixed(date: '10-29', code: 'sant_narcis', text: 'Sant Narcís')],
                        easter_holidays: [Holiday::easter(name: HolidayEaster::whitMonday, text: 'Segunda Pascua')],
                    ),
                ],
            ),
        );

        $this->assertContains('2030-01-07', Holidays::for(country: 'es', year: 2030));
        $this->assertContains('2029-06-25', Holidays::for(region: 'es-ct', year: 2029));
        $this->assertContains('2026-10-29', Holidays::for(city: 'girona', year: 2026));
        $this->assertContains('2026-06-24', Holidays::for(city: 'girona', year: 2026));
        // La definición por defecto de Barcelona se mantiene
        $this->assertContains('2026-09-24', Holidays::for(city: 'barcelona', year: 2026));
    }

    public function test_user_can_add_only_year_exceptions(): void
    {
        $this->assertNotContains('2028-09-25', Holidays::for(city: 'bcn', year: 2028));

        Holiday::define(
            Holiday::addYearException(for: 'country', name: 'es', year: 2030, code: HolidayDay::immaculateConception, newDate: '2030-12-09'),
            Holiday::addYearException(year: 2028, code: HolidayDay::laMerce, newDate: '2028-09-25', text: 'La Mercè (trasladado)'),
        );

        $this->assertContains('2028-09-25', Holidays::for(city: 'bcn', year: 2028));
        $this->assertContains('2030-12-09', Holidays::for(country: 'es', year: 2030));
    }

    protected function withoutPackageDefinitions($app): void
    {
        $app['config']->set('holidays.package_definitions', []);
    }

    #[DefineEnvironment('withoutPackageDefinitions')]
    public function test_package_definitions_can_be_disabled(): void
    {
        $this->assertSame([], Holidays::get());

        Holiday::define(Holiday::country('pt', national: Holiday::national(fixed: [Holiday::fixed('06-10', 'portugal_day', 'Dia de Portugal')])));

        $this->assertNull(Holiday::getCountry('es'));
        $this->assertSame(['pt'], array_keys(Holiday::countries()));
        $this->assertSame(['2026-06-10'], Holidays::for(country: 'pt', year: 2026));
    }

    public function test_unknown_package_definition_throws(): void
    {
        $this->app['config']->set('holidays.package_definitions', ['zz']);
        $this->app->forgetInstance(DefinitionRegistry::class);

        $this->expectException(InvalidHolidayDefinition::class);
        $this->app->make(DefinitionRegistry::class)->countries();
    }

    public function test_unknown_driver_throws(): void
    {
        $this->app['config']->set('holidays.driver', 'redis');
        $this->app->forgetInstance(HolidayRepository::class);

        $this->expectException(InvalidArgumentException::class);
        $this->app->make(HolidayRepository::class);
    }
}
