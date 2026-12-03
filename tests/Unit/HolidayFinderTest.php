<?php

declare(strict_types=1);

namespace Thehouseofel\Holidays\Tests\Unit;

use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use Thehouseofel\Holidays\Domain\HolidaySettings;
use Thehouseofel\Holidays\Domain\Objects\ResolvedHoliday;
use Thehouseofel\Holidays\Domain\Services\HolidayFinder;
use Thehouseofel\Holidays\Domain\Support\DefaultHolidayTranslator;
use Thehouseofel\Holidays\Domain\Support\FixedClock;
use Thehouseofel\Holidays\Tests\Support\InMemoryHolidayRepository;

class HolidayFinderTest extends TestCase
{
    private InMemoryHolidayRepository $repository;

    protected function setUp(): void
    {
        $rows = [];
        foreach ([2025, 2026] as $year) {
            $rows[] = new ResolvedHoliday('es', 'all', 'all', "$year-01-01", $year, 'new_year', 'Año Nuevo');
            $rows[] = new ResolvedHoliday('es', 'es-ct', 'all', "$year-06-24", $year, 'sant_joan', 'Sant Joan');
            $rows[] = new ResolvedHoliday('es', 'es-md', 'all', "$year-05-02", $year, 'madrid', 'Madrid');
            $rows[] = new ResolvedHoliday('es', 'es-ct', 'barcelona', "$year-09-24", $year, 'la_merce', 'La Mercè');
            $rows[] = new ResolvedHoliday('es', 'es-ct', 'girona', "$year-10-29", $year, 'sant_narcis', 'Sant Narcís');
            $rows[] = new ResolvedHoliday('de', 'all', 'all', "$year-10-03", $year, 'unity', 'Tag der Deutschen Einheit');
            $rows[] = new ResolvedHoliday('de', 'de-bw', 'all', "$year-01-06", $year, 'epiphany', 'Heilige Drei Könige');
        }
        // Mismo día a nivel nacional y regional
        $rows[] = new ResolvedHoliday('es', 'es-ct', 'all', '2026-01-01', 2026, 'dup', 'Duplicado');

        $this->repository = new InMemoryHolidayRepository($rows);
    }

    private function finder(?HolidaySettings $settings = null): HolidayFinder
    {
        return new HolidayFinder(
            $this->repository,
            $settings ?? new HolidaySettings(cityAliases: ['bcn' => 'barcelona']),
            new FixedClock('2026-03-15 10:00:00'),
        );
    }

    private function dates(HolidayFinder $finder, mixed ...$args): array
    {
        return $finder->dates($finder->query(...$args));
    }

    public function test_defaults_without_region_or_city_return_national(): void
    {
        $this->assertSame(['2026-01-01'], $this->dates($this->finder()));
    }

    public function test_defaults_with_region_and_city(): void
    {
        $finder = $this->finder(new HolidaySettings(defaultCountry: 'es', defaultRegion: 'es-ct', defaultCity: 'barcelona'));

        $this->assertSame(['2026-01-01', '2026-06-24', '2026-09-24'], $this->dates($finder));
        $this->assertSame(['2025-01-01', '2025-06-24', '2025-09-24'], $this->dates($finder, year: 2025));
    }

    public function test_explicit_country_does_not_apply_default_region_or_city(): void
    {
        $finder = $this->finder(new HolidaySettings(defaultRegion: 'es-ct', defaultCity: 'barcelona'));

        $this->assertSame(['2026-01-01'], $this->dates($finder, country: 'ES', year: 2026));
    }

    public function test_region(): void
    {
        $this->assertSame(['2026-01-01', '2026-05-02'], $this->dates($this->finder(), region: 'es-md'));
    }

    public function test_region_infers_country_from_iso_code(): void
    {
        $this->assertSame(['2026-01-06', '2026-10-03'], $this->dates($this->finder(), region: 'DE-BW', year: 2026));
    }

    public function test_city_infers_region_and_resolves_aliases(): void
    {
        $this->assertSame(['2026-01-01', '2026-06-24', '2026-09-24'], $this->dates($this->finder(), city: 'BCN', year: 2026));
        $this->assertSame(['2026-01-01', '2026-06-24', '2026-10-29'], $this->dates($this->finder(), city: 'girona'));
    }

    public function test_unknown_city_returns_national_only(): void
    {
        $this->assertSame(['2026-01-01'], $this->dates($this->finder(), city: 'nowhere'));
    }

    public function test_multiple_years(): void
    {
        $dates = $this->dates($this->finder(), years: [2026, 2025, 2026], city: 'barcelona');

        $this->assertSame(['2025-01-01', '2025-06-24', '2025-09-24', '2026-01-01', '2026-06-24', '2026-09-24'], $dates);
    }

    public function test_query_normalization(): void
    {
        $query = $this->finder()->query(country: ' ES ', years: ['2027', 2025], city: 'bcn');

        $this->assertSame('es', $query->country);
        $this->assertNull($query->region);
        $this->assertSame('barcelona', $query->city);
        $this->assertSame([2025, 2027], $query->years);

        $this->assertSame([2026], $this->finder()->query(years: [])->years);
        $this->assertSame([2024], $this->finder()->query(year: 2024)->years);
    }

    public function test_find_returns_details_without_duplicated_dates(): void
    {
        $finder = $this->finder();
        $holidays = $finder->find($finder->query(region: 'es-ct'));

        $this->assertCount(2, $holidays);
        $this->assertSame('new_year', $holidays[0]->code);
        // Los nombres se traducen por code al leer (por defecto, inglés de los enums)
        $this->assertSame("New Year's Day", $holidays[0]->name);
        $this->assertSame("St. John's Day", $holidays[1]->name);
    }

    public function test_find_translates_names_with_given_translator(): void
    {
        $this->repository = new InMemoryHolidayRepository([
            new ResolvedHoliday('es', 'all', 'all', '2026-01-01', 2026, 'new_year', 'Año Nuevo'),
            new ResolvedHoliday('es', 'all', 'all', '2026-01-07', 2026, 'three_kings_day', 'Reyes', moved: true),
            new ResolvedHoliday('es', 'all', 'all', '2026-03-03', 2026, 'unknown', 'Fiesta local'),
            new ResolvedHoliday('es', 'all', 'all', '2026-04-04', 2026, 'christmas_day', 'Texto propio', customName: true),
        ]);

        $finder = new HolidayFinder(
            $this->repository,
            new HolidaySettings(),
            new FixedClock('2026-03-15 10:00:00'),
            new DefaultHolidayTranslator(['new_year' => 'Any Nou', 'three_kings_day' => 'Reis'], ':name (traslladat)'),
        );

        $names = array_map(fn (ResolvedHoliday $h) => $h->name, $finder->find($finder->query(year: 2026)));

        $this->assertSame(['Any Nou', 'Reis (traslladat)', 'Fiesta local', 'Texto propio'], $names);
    }

    public function test_is_holiday(): void
    {
        $finder = $this->finder();

        $this->assertTrue($finder->isHoliday('2026-01-01'));
        $this->assertTrue($finder->isHoliday('2026-09-24 18:30:00', city: 'bcn'));
        $this->assertTrue($finder->isHoliday(new DateTimeImmutable('2025-06-24'), region: 'es-ct'));
        $this->assertFalse($finder->isHoliday('2026-06-24'));
        $this->assertFalse($finder->isHoliday('2026-09-24', region: 'es-ct'));
        $this->assertTrue($finder->isHoliday('24 June 2026', region: 'es-ct'));
    }
}
