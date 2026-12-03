<?php

declare(strict_types=1);

namespace Thehouseofel\Holidays\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Thehouseofel\Holidays\Domain\Definition\CountryDefinition;
use Thehouseofel\Holidays\Domain\Definition\DefinitionRegistry;
use Thehouseofel\Holidays\Domain\Definition\HolidayBuilder as Holiday;
use Thehouseofel\Holidays\Domain\Enums\HolidayDay;
use Thehouseofel\Holidays\Domain\Enums\HolidayEaster;
use Thehouseofel\Holidays\Domain\Exceptions\InvalidHolidayDefinition;

class DefinitionRegistryTest extends TestCase
{
    private function defaults(): CountryDefinition
    {
        return Holiday::country(
            country: 'es',
            national: Holiday::national(
                fixed: [
                    Holiday::fixed(date: '01-01', code: HolidayDay::newYear, text: 'Año Nuevo'),
                    Holiday::fixed(date: '01-06', code: HolidayDay::threeKingsDay, text: 'Reyes'),
                ],
                easter_holidays: [Holiday::easter(name: HolidayEaster::goodFriday, text: 'Viernes Santo')],
                yearly_exceptions: [Holiday::yearException(year: 2026, code: HolidayDay::allSaintsDay)],
            ),
            regions: [
                Holiday::region(key: 'es-ct', fixed: [Holiday::fixed(date: '06-24', code: HolidayDay::santJoan, text: 'Sant Joan')]),
                Holiday::region(key: 'es-md', fixed: [Holiday::fixed(date: '05-02', code: HolidayDay::communityOfMadridDay, text: 'Madrid')]),
            ],
            cities: [
                Holiday::city(key: 'barcelona', region: 'es-ct', fixed: [Holiday::fixed(date: '09-24', code: HolidayDay::laMerce, text: 'La Mercè')]),
            ],
        );
    }

    private function registry(): DefinitionRegistry
    {
        return (new DefinitionRegistry())->registerDefaults(fn () => $this->defaults());
    }

    public function test_defaults_are_resolved_lazily(): void
    {
        $called = 0;
        $registry = (new DefinitionRegistry())->registerDefaults(function () use (&$called) {
            $called++;

            return $this->defaults();
        });

        $this->assertSame(0, $called);
        $this->assertNotNull($registry->getCountry('ES'));
        $registry->countries();
        $this->assertSame(1, $called);
        $this->assertNull($registry->getCountry('fr'));
    }

    public function test_defaults_can_return_an_array_of_countries(): void
    {
        $registry = (new DefinitionRegistry())->registerDefaults(fn () => [Holiday::country('es'), Holiday::country('fr')]);

        $this->assertSame(['es', 'fr'], array_keys($registry->countries()));
    }

    public function test_invalid_defaults_throw(): void
    {
        $registry = (new DefinitionRegistry())->registerDefaults(fn () => 'nope');

        $this->expectException(InvalidHolidayDefinition::class);
        $registry->countries();
    }

    public function test_user_definitions_merge_by_code(): void
    {
        $registry = $this->registry()->define(
            Holiday::country(
                country: 'es',
                national: Holiday::national(
                    fixed: [
                        Holiday::fixed(date: '01-06', code: HolidayDay::threeKingsDay, text: 'Reyes Magos'),
                        Holiday::fixed(date: '03-19', code: HolidayDay::stJosephDay, text: 'San José'),
                    ],
                    yearly_exceptions: [Holiday::yearException(year: 2030, code: HolidayDay::threeKingsDay, newDate: '2030-01-07')],
                ),
            ),
        );

        $national = $registry->getCountry('es')->national;

        $this->assertSame(['new_year', 'three_kings_day', 'st_joseph_day'], array_keys($national->fixed));
        $this->assertSame('Reyes Magos', $national->fixed['three_kings_day']->text);
        $this->assertSame(['good_friday'], array_keys($national->easterHolidays));
        $this->assertSame(['2026:all_saints_day', '2030:three_kings_day'], array_keys($national->yearlyExceptions));

        // Regiones y ciudades no mencionadas se mantienen
        $this->assertNotNull($registry->getCountry('es')->region('es-md'));
        $this->assertNotNull($registry->getCountry('es')->city('barcelona'));
    }

    public function test_only_exceptions_can_be_defined_without_touching_the_rest(): void
    {
        $registry = $this->registry()->define(
            Holiday::country(
                country: 'es',
                regions: [Holiday::region(key: 'es-ct', yearly_exceptions: [Holiday::yearException(year: 2029, code: HolidayDay::santJoan, newDate: '2029-06-25')])],
                cities: [Holiday::city(key: 'barcelona', yearly_exceptions: [Holiday::yearException(year: 2028, code: HolidayDay::laMerce, newDate: '2028-09-25')])],
            ),
        );

        $country = $registry->getCountry('es');

        $this->assertSame(['sant_joan'], array_keys($country->region('es-ct')->fixed));
        $this->assertSame(['2029:sant_joan'], array_keys($country->region('es-ct')->yearlyExceptions));
        $this->assertSame('es-ct', $country->city('barcelona')->region);
        $this->assertSame(['la_merce'], array_keys($country->city('barcelona')->fixed));
        $this->assertSame(['2028:la_merce'], array_keys($country->city('barcelona')->yearlyExceptions));
    }

    public function test_empty_list_overrides_nothing_but_null_keeps(): void
    {
        $registry = $this->registry()->define(
            Holiday::country(country: 'es', national: Holiday::national(easter_holidays: [])),
        );

        // array_replace con [] mantiene los existentes: [] no borra (para borrar se usa replace)
        $this->assertCount(1, $registry->getCountry('es')->national->easter());
    }

    public function test_replace_level(): void
    {
        $registry = $this->registry()->define(
            Holiday::country(
                country: 'es',
                regions: [Holiday::region(key: 'es-ct', fixed: [Holiday::fixed('09-11', HolidayDay::nationalDayOfCatalonia, 'Diada')], replace: true)],
                cities: [Holiday::city(key: 'barcelona', replace: true)],
            ),
        );

        $country = $registry->getCountry('es');
        $this->assertSame(['national_day_of_catalonia'], array_keys($country->region('es-ct')->fixed));
        $this->assertSame([], $country->city('barcelona')->fixedHolidays());
        $this->assertNull($country->city('barcelona')->region);
    }

    public function test_replace_country(): void
    {
        $registry = $this->registry()->define(Holiday::country(country: 'es', regions: [Holiday::region('es-an')], replace: true));

        $country = $registry->getCountry('es');
        $this->assertSame([], $country->national->fixedHolidays());
        $this->assertSame(['es-an'], array_keys($country->regions));
        $this->assertSame([], $country->cities);
    }

    public function test_new_countries_are_added(): void
    {
        $registry = $this->registry()->define(Holiday::country(country: 'pt'));

        $this->assertSame(['es', 'pt'], array_keys($registry->countries()));
    }

    public function test_add_year_exception_with_explicit_target(): void
    {
        $registry = $this->registry()->define(
            Holiday::addYearException(year: 2030, code: HolidayDay::threeKingsDay, newDate: '2030-01-07', for: 'country', name: 'es'),
            Holiday::addYearException(year: 2029, code: HolidayDay::santJoan, newDate: '2029-06-25', for: 'region', name: 'es-ct'),
            Holiday::addYearException(year: 2028, code: HolidayDay::laMerce, newDate: '2028-09-25', for: 'city', name: 'barcelona'),
        );

        $country = $registry->getCountry('es');
        $this->assertArrayHasKey('2030:three_kings_day', $country->national->yearlyExceptions);
        $this->assertArrayHasKey('2026:all_saints_day', $country->national->yearlyExceptions);
        $this->assertArrayHasKey('2029:sant_joan', $country->region('es-ct')->yearlyExceptions);
        $this->assertArrayHasKey('2028:la_merce', $country->city('barcelona')->yearlyExceptions);
    }

    public function test_add_year_exception_locates_the_scope_by_code(): void
    {
        $registry = $this->registry()->define(
            Holiday::addYearException(year: 2028, code: HolidayDay::laMerce, newDate: '2028-09-25', text: 'La Mercè (trasladado)'),
            Holiday::addYearException(year: 2029, code: HolidayDay::santJoan, newDate: '2029-06-25'),
        );

        $country = $registry->getCountry('es');
        $this->assertSame('La Mercè (trasladado)', $country->city('barcelona')->yearlyExceptions['2028:la_merce']->text);
        $this->assertArrayHasKey('2029:sant_joan', $country->region('es-ct')->yearlyExceptions);
    }

    public function test_patches_apply_after_definitions_regardless_of_order(): void
    {
        $registry = (new DefinitionRegistry())->define(
            Holiday::addYearException(year: 2028, code: 'fiesta', newDate: '2028-05-03'),
            Holiday::country('pt', national: Holiday::national(fixed: [Holiday::fixed('05-02', 'fiesta', 'Fiesta')])),
        );

        $this->assertArrayHasKey('2028:fiesta', $registry->getCountry('pt')->national->yearlyExceptions);
    }

    public function test_add_year_exception_region_created_from_iso_prefix(): void
    {
        $registry = $this->registry()->define(
            Holiday::addYearException(year: 2026, code: HolidayDay::allSaintsDay, newDate: '2026-11-02', for: 'region', name: 'es-an'),
        );

        $this->assertArrayHasKey('2026:all_saints_day', $registry->getCountry('es')->region('es-an')->yearlyExceptions);
    }

    public function test_add_year_exception_creates_country_when_explicit(): void
    {
        $registry = $this->registry()->define(
            Holiday::addYearException(year: 2026, code: 'x', newDate: '2026-02-02', for: 'country', name: 'fr'),
        );

        $this->assertArrayHasKey('2026:x', $registry->getCountry('fr')->national->yearlyExceptions);
    }

    public function test_add_year_exception_unknown_code_throws(): void
    {
        $registry = $this->registry()->define(Holiday::addYearException(year: 2026, code: 'unknown', newDate: '2026-02-02'));

        $this->expectException(InvalidHolidayDefinition::class);
        $this->expectExceptionMessage('unknown');
        $registry->countries();
    }

    public function test_add_year_exception_ambiguous_code_throws(): void
    {
        $registry = $this->registry()->define(
            Holiday::country('pt', national: Holiday::national(fixed: [Holiday::fixed('01-01', HolidayDay::newYear, 'Ano Novo')])),
            Holiday::addYearException(year: 2026, code: HolidayDay::newYear),
        );

        $this->expectException(InvalidHolidayDefinition::class);
        $this->expectExceptionMessage('varios niveles');
        $registry->countries();
    }

    public function test_add_year_exception_ambiguity_resolved_with_country(): void
    {
        $registry = $this->registry()->define(
            Holiday::country('pt', national: Holiday::national(fixed: [Holiday::fixed('01-01', HolidayDay::newYear, 'Ano Novo')])),
            Holiday::addYearException(year: 2026, code: HolidayDay::newYear, country: 'pt'),
        );

        $this->assertArrayHasKey('2026:new_year', $registry->getCountry('pt')->national->yearlyExceptions);
        $this->assertArrayNotHasKey('2026:new_year', $registry->getCountry('es')->national->yearlyExceptions);
    }

    public function test_add_year_exception_unknown_city_throws(): void
    {
        $registry = $this->registry()->define(Holiday::addYearException(year: 2026, code: 'x', newDate: '2026-02-02', for: 'city', name: 'girona'));

        $this->expectException(InvalidHolidayDefinition::class);
        $registry->countries();
    }

    public function test_add_year_exception_region_without_country_throws(): void
    {
        $registry = $this->registry()->define(Holiday::addYearException(year: 2026, code: 'x', newDate: '2026-02-02', for: 'region', name: 'bavaria'));

        $this->expectException(InvalidHolidayDefinition::class);
        $registry->countries();
    }

    public function test_version_and_flush(): void
    {
        $registry = $this->registry();
        $version = $registry->version();

        $registry->define(Holiday::country('pt'));
        $this->assertGreaterThan($version, $registry->version());
        $this->assertArrayHasKey('pt', $registry->countries());

        $registry->flush();
        $this->assertSame(['es'], array_keys($registry->countries()));

        $registry->flush(withDefaults: true);
        $this->assertSame([], $registry->countries());
    }
}
