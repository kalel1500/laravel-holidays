<?php

declare(strict_types=1);

namespace Thehouseofel\Holidays\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Thehouseofel\Holidays\Domain\Definition\HolidayBuilder as Holiday;
use Thehouseofel\Holidays\Domain\Enums\HolidayDay;
use Thehouseofel\Holidays\Domain\Enums\HolidayEaster;
use Thehouseofel\Holidays\Domain\Enums\HolidayScope;
use Thehouseofel\Holidays\Domain\Exceptions\InvalidHolidayDefinition;

class DefinitionObjectsTest extends TestCase
{
    public function test_fixed_holiday(): void
    {
        $holiday = Holiday::fixed(date: '01-06', code: HolidayDay::threeKingsDay, text: 'Reyes');

        $this->assertSame('three_kings_day', $holiday->code);
        $this->assertSame('2026-01-06', $holiday->dateFor(2026));
    }

    public function test_fixed_holiday_rejects_invalid_dates(): void
    {
        $this->expectException(InvalidHolidayDefinition::class);
        Holiday::fixed(date: '2026-01-06', code: 'x', text: 'x');
    }

    public function test_easter_holiday_uses_enum_value_as_default_code(): void
    {
        $holiday = Holiday::easter(name: HolidayEaster::goodFriday, text: 'Viernes Santo');

        $this->assertSame('good_friday', $holiday->code);
        $this->assertSame('2026-04-03', $holiday->dateFor(2026));
        $this->assertSame('custom', Holiday::easter(HolidayEaster::easterMonday, 'x', 'custom')->code);
    }

    public function test_easter_offsets(): void
    {
        $expected = [
            'maundy_thursday' => '2026-04-02',
            'good_friday'     => '2026-04-03',
            'easter_sunday'   => '2026-04-05',
            'easter_monday'   => '2026-04-06',
            'ascension_day'   => '2026-05-14',
            'whit_sunday'     => '2026-05-24',
            'whit_monday'     => '2026-05-25',
            'corpus_christi'  => '2026-06-04',
            'ash_wednesday'   => '2026-02-18',
        ];

        foreach ($expected as $case => $date) {
            $this->assertSame($date, Holiday::easter(HolidayEaster::from($case), 'x')->dateFor(2026), $case);
        }
    }

    public function test_year_exception_accepts_month_day(): void
    {
        $exception = Holiday::yearException(year: 2026, code: HolidayDay::laMerce, newDate: '09-25');

        $this->assertSame('2026-09-25', $exception->newDate);
        $this->assertSame('2026:la_merce', $exception->key());
        $this->assertNull(Holiday::yearException(year: 2026, code: 'x')->newDate);
    }

    public function test_year_exception_rejects_date_of_other_year(): void
    {
        $this->expectException(InvalidHolidayDefinition::class);
        Holiday::yearException(year: 2026, code: 'x', newDate: '2027-01-01');
    }

    public function test_year_exception_rejects_invalid_date(): void
    {
        $this->expectException(InvalidHolidayDefinition::class);
        Holiday::yearException(year: 2026, code: 'x', newDate: '2026-02-30');
    }

    public function test_lists_only_accept_their_type(): void
    {
        $this->expectException(InvalidHolidayDefinition::class);
        Holiday::national(fixed: [Holiday::easter(HolidayEaster::goodFriday, 'x')]);
    }

    public function test_keys_are_normalized(): void
    {
        $city = Holiday::city(key: ' Barcelona ', region: 'ES-CT');
        $country = Holiday::country(country: 'ES', cities: [$city]);

        $this->assertSame('barcelona', $city->key);
        $this->assertSame('es-ct', $city->region);
        $this->assertSame('es', $country->code);
        $this->assertSame($city, $country->city('BARCELONA'));
    }

    public function test_add_year_exception_patch(): void
    {
        $patch = Holiday::addYearException(year: 2030, code: HolidayDay::threeKingsDay, newDate: '2030-01-07', for: 'national', name: 'ES');

        $this->assertSame(HolidayScope::country, $patch->scope);
        $this->assertSame('es', $patch->name);
        $this->assertSame('2030-01-07', $patch->exception->newDate);
    }

    public function test_invalid_scope(): void
    {
        $this->expectException(InvalidHolidayDefinition::class);
        Holiday::addYearException(year: 2030, code: 'x', for: 'planet');
    }

    public function test_country_locate(): void
    {
        $country = Holiday::country(
            country: 'es',
            national: Holiday::national(fixed: [Holiday::fixed('01-01', 'new_year', 'x')]),
            regions: [Holiday::region('es-ct', fixed: [Holiday::fixed('06-24', 'sant_joan', 'x')])],
            cities: [Holiday::city('barcelona', 'es-ct', easter_holidays: [Holiday::easter(HolidayEaster::whitMonday, 'x')])],
        );

        $this->assertSame([['scope' => HolidayScope::country, 'key' => 'es']], $country->locate('new_year'));
        $this->assertSame([['scope' => HolidayScope::region, 'key' => 'es-ct']], $country->locate('sant_joan'));
        $this->assertSame([['scope' => HolidayScope::city, 'key' => 'barcelona']], $country->locate('whit_monday'));
        $this->assertSame([], $country->locate('new_year', HolidayScope::city));
    }
}
