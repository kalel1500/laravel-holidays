<?php

declare(strict_types=1);

namespace Thehouseofel\Holidays\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Thehouseofel\Holidays\Domain\Enums\HolidayDay;
use Thehouseofel\Holidays\Domain\Exceptions\InvalidHolidayDefinition;
use Thehouseofel\Holidays\Domain\Support\Dates;

class DatesTest extends TestCase
{
    public static function easterProvider(): array
    {
        return [
            [1999, '1999-04-04'],
            [2000, '2000-04-23'],
            [2019, '2019-04-21'],
            [2024, '2024-03-31'],
            [2025, '2025-04-20'],
            [2026, '2026-04-05'],
            [2027, '2027-03-28'],
            [2038, '2038-04-25'],
            [2100, '2100-03-28'],
        ];
    }

    #[DataProvider('easterProvider')]
    public function test_easter_sunday(int $year, string $expected): void
    {
        $this->assertSame($expected, Dates::easterSunday($year));
        $this->assertTrue(Dates::isSunday($expected));
    }

    public function test_add_days_crosses_months(): void
    {
        $this->assertSame('2026-04-03', Dates::addDays('2026-04-05', -2));
        $this->assertSame('2026-05-25', Dates::addDays('2026-04-05', 50));
    }

    public function test_is_sunday(): void
    {
        $this->assertTrue(Dates::isSunday('2026-11-01'));
        $this->assertFalse(Dates::isSunday('2026-11-02'));
    }

    public function test_month_day_validation(): void
    {
        $this->assertTrue(Dates::isValidMonthDay('02-29'));
        $this->assertTrue(Dates::isValidMonthDay('12-31'));
        $this->assertFalse(Dates::isValidMonthDay('13-01'));
        $this->assertFalse(Dates::isValidMonthDay('02-30'));
        $this->assertFalse(Dates::isValidMonthDay('2026-01-01'));
        $this->assertFalse(Dates::isValidMonthDay('1-1'));
    }

    public function test_from_month_day_skips_non_leap_years(): void
    {
        $this->assertSame('2028-02-29', Dates::fromMonthDay(2028, '02-29'));
        $this->assertNull(Dates::fromMonthDay(2026, '02-29'));
    }

    public function test_normalize_code(): void
    {
        $this->assertSame('new_year', Dates::normalizeCode(HolidayDay::newYear));
        $this->assertSame('custom', Dates::normalizeCode(' custom '));

        $this->expectException(InvalidHolidayDefinition::class);
        Dates::normalizeCode('  ');
    }

    public function test_normalize_key(): void
    {
        $this->assertSame('es-ct', Dates::normalizeKey(' ES-CT '));

        $this->expectException(InvalidHolidayDefinition::class);
        Dates::normalizeKey('');
    }
}
