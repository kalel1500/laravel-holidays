<?php

declare(strict_types=1);

namespace Thehouseofel\Holidays\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Thehouseofel\Holidays\Domain\Definition\CountryDefinition;
use Thehouseofel\Holidays\Domain\Definition\DefinitionRegistry;
use Thehouseofel\Holidays\Domain\HolidaySettings;
use Thehouseofel\Holidays\Domain\Services\HolidayCalculator;
use Thehouseofel\Holidays\Domain\Services\HolidayCompiler;
use Thehouseofel\Holidays\Domain\Services\HolidayFinder;
use Thehouseofel\Holidays\Domain\Support\FixedClock;
use Thehouseofel\Holidays\Tests\Support\InMemoryHolidayRepository;

/**
 * Comprueba las definiciones de España incluidas en el paquete (definitions/es.php).
 */
class SpainDefinitionTest extends TestCase
{
    private function spain(): CountryDefinition
    {
        return require dirname(__DIR__, 2) . '/definitions/es.php';
    }

    private function finder(int $year): HolidayFinder
    {
        $registry = (new DefinitionRegistry())->registerDefaults(fn () => $this->spain());
        $clock = new FixedClock("$year-06-01");
        $compilation = (new HolidayCompiler($registry, new HolidayCalculator(), new HolidaySettings(), $clock))->compile([$year]);

        return new HolidayFinder(
            new InMemoryHolidayRepository($compilation->holidays),
            new HolidaySettings(cityAliases: ['bcn' => 'barcelona']),
            $clock,
        );
    }

    private function dates(int $year, mixed ...$args): array
    {
        $finder = $this->finder($year);

        return $finder->dates($finder->query(...$args, year: $year));
    }

    public function test_definition_structure(): void
    {
        $spain = $this->spain();

        $this->assertSame('es', $spain->code);
        $this->assertCount(9, $spain->national->fixedHolidays());
        $this->assertSame(['es-ct', 'es-md'], array_keys($spain->regions));
        $this->assertSame(['barcelona'], array_keys($spain->cities));
        $this->assertSame('es-ct', $spain->city('barcelona')->region);
    }

    public function test_national_2026(): void
    {
        $this->assertSame([
            '2026-01-01', '2026-01-06', '2026-04-03', '2026-05-01', '2026-08-15', '2026-10-12', '2026-12-08', '2026-12-25',
        ], $this->dates(2026, country: 'es'));
    }

    public function test_barcelona_2026(): void
    {
        $this->assertSame([
            '2026-01-01', '2026-01-06', '2026-04-03', '2026-04-06', '2026-05-01', '2026-05-25', '2026-06-24',
            '2026-08-15', '2026-09-11', '2026-09-24', '2026-10-12', '2026-12-08', '2026-12-25', '2026-12-26',
        ], $this->dates(2026, city: 'bcn'));
    }

    public function test_madrid_2026_moves_sunday_holidays(): void
    {
        $this->assertSame([
            '2026-01-01', '2026-01-06', '2026-04-02', '2026-04-03', '2026-05-01', '2026-05-02', '2026-08-15',
            '2026-10-12', '2026-11-02', '2026-12-07', '2026-12-08', '2026-12-25',
        ], $this->dates(2026, region: 'es-md'));
    }

    public function test_2026_has_no_pending_sunday_warnings(): void
    {
        $result = (new HolidayCalculator())->calculate($this->spain(), 2026);

        $this->assertSame([], $result->warnings);
    }

    public function test_known_future_sunday_warnings(): void
    {
        $calculator = new HolidayCalculator();
        $ids = fn (int $year) => array_map(fn ($w) => $w->id(), $calculator->calculate($this->spain(), $year)->warnings);

        $this->assertContains('es:city:barcelona:la_merce:2028', $ids(2028));
        $this->assertContains('es:region:es-ct:sant_joan:2029', $ids(2029));
        $this->assertContains('es:country:es:three_kings_day:2030', $ids(2030));
        $this->assertContains('es:country:es:immaculate_conception:2030', $ids(2030));
    }
}
