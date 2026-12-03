<?php

declare(strict_types=1);

namespace Thehouseofel\Holidays\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Thehouseofel\Holidays\Domain\Definition\DefinitionRegistry;
use Thehouseofel\Holidays\Domain\Definition\HolidayBuilder as Holiday;
use Thehouseofel\Holidays\Domain\HolidaySettings;
use Thehouseofel\Holidays\Domain\Objects\HolidayCompilation;
use Thehouseofel\Holidays\Domain\Services\HolidayCalculator;
use Thehouseofel\Holidays\Domain\Services\HolidayCompiler;
use Thehouseofel\Holidays\Domain\Support\FixedClock;
use Thehouseofel\Holidays\Domain\Support\SystemClock;

class HolidayCompilerAndSettingsTest extends TestCase
{
    private function registry(): DefinitionRegistry
    {
        return (new DefinitionRegistry())->define(
            Holiday::country('es', national: Holiday::national(fixed: [Holiday::fixed('01-01', 'new_year', 'Año Nuevo')])),
            Holiday::country('pt', national: Holiday::national(fixed: [Holiday::fixed('06-10', 'portugal_day', 'Dia de Portugal')])),
        );
    }

    private function compiler(HolidaySettings $settings = new HolidaySettings()): HolidayCompiler
    {
        return new HolidayCompiler($this->registry(), new HolidayCalculator(), $settings, new FixedClock('2026-12-31 23:00:00'));
    }

    public function test_default_years_are_current_and_next(): void
    {
        $compilation = $this->compiler()->compile();

        $this->assertSame([2026, 2027], $compilation->years);
        $this->assertSame(['es', 'pt'], $compilation->countries);
        $this->assertSame(
            ['es:2026-01-01', 'es:2027-01-01', 'pt:2026-06-10', 'pt:2027-06-10'],
            array_map(fn ($h) => "$h->country:$h->date", $compilation->holidays),
        );
        $this->assertCount(1, $compilation->holidaysFor('pt', 2027));
    }

    public function test_years_and_countries_from_settings(): void
    {
        $compiler = $this->compiler(new HolidaySettings(yearsBefore: 1, yearsAfter: 2, countries: ['PT', 'fr']));
        $compilation = $compiler->compile();

        $this->assertSame([2025, 2026, 2027, 2028], $compilation->years);
        $this->assertSame(['pt'], $compilation->countries);
    }

    public function test_explicit_years_and_countries(): void
    {
        $compilation = $this->compiler()->compile([2030, '2029', 2030], ['es']);

        $this->assertSame([2029, 2030], $compilation->years);
        $this->assertSame(['es'], $compilation->countries);
        $this->assertCount(2, $compilation->holidays);
    }

    public function test_compilation_merge(): void
    {
        $merged = (new HolidayCompilation(years: [2027], countries: ['es']))->merge(new HolidayCompilation(years: [2026, 2027], countries: ['es', 'pt']));

        $this->assertSame([2026, 2027], $merged->years);
        $this->assertSame(['es', 'pt'], $merged->countries);
    }

    public function test_settings_defaults_do_not_need_the_container(): void
    {
        $settings = new HolidaySettings();

        $this->assertSame('es', $settings->defaultCountry);
        $this->assertNull($settings->defaultRegion);
        $this->assertNull($settings->defaultCity);
        $this->assertSame([], $settings->cityAliases);
        $this->assertNull($settings->countries);
        $this->assertSame([2026, 2027], $settings->yearsAround(2026));
    }

    public function test_settings_from_array(): void
    {
        $settings = HolidaySettings::fromArray([
            'defaults'     => ['country' => 'ES', 'region' => 'es-ct', 'city' => ''],
            'city_aliases' => ['BCN' => 'Barcelona'],
            'years'        => ['before' => 1, 'after' => -5],
            'countries'    => ['es'],
        ]);

        $this->assertSame('es', $settings->defaultCountry);
        $this->assertSame('es-ct', $settings->defaultRegion);
        $this->assertNull($settings->defaultCity);
        $this->assertSame(['bcn' => 'barcelona'], $settings->cityAliases);
        $this->assertSame([2025, 2026], $settings->yearsAround(2026));
        $this->assertSame(['es'], $settings->countries);
        $this->assertSame('barcelona', $settings->resolveCity(' bcn '));
        $this->assertSame('girona', $settings->resolveCity('Girona'));
        $this->assertNull($settings->resolveCity(null));

        $this->assertSame('es', HolidaySettings::fromArray([])->defaultCountry);
    }

    public function test_system_clock(): void
    {
        $this->assertSame('Europe/Madrid', (new SystemClock('Europe/Madrid'))->now()->getTimezone()->getName());
    }
}
