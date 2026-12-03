<?php

declare(strict_types=1);

namespace Thehouseofel\Holidays\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Thehouseofel\Holidays\Domain\Definition\CountryDefinition;
use Thehouseofel\Holidays\Domain\Definition\HolidayBuilder as Holiday;
use Thehouseofel\Holidays\Domain\Enums\HolidayDay;
use Thehouseofel\Holidays\Domain\Enums\HolidayEaster;
use Thehouseofel\Holidays\Domain\Enums\HolidayScope;
use Thehouseofel\Holidays\Domain\Objects\ResolvedHoliday;
use Thehouseofel\Holidays\Domain\Services\HolidayCalculator;
use Thehouseofel\Holidays\Domain\Support\DefaultHolidayTranslator;

class HolidayCalculatorTest extends TestCase
{
    private function rows(CountryDefinition $country, int $year): array
    {
        return array_map(
            fn (ResolvedHoliday $h) => implode('|', [$h->region, $h->city, $h->date, $h->code, $h->name]),
            (new HolidayCalculator())->calculate($country, $year)->holidays,
        );
    }

    public function test_levels_are_resolved_in_order(): void
    {
        $country = Holiday::country(
            country: 'es',
            national: Holiday::national(
                fixed: [Holiday::fixed('01-01', HolidayDay::newYear, 'Año Nuevo')],
                easter_holidays: [Holiday::easter(HolidayEaster::goodFriday, 'Viernes Santo')],
            ),
            regions: [Holiday::region('es-ct', easter_holidays: [Holiday::easter(HolidayEaster::easterMonday, 'Lunes de Pascua')])],
            cities: [
                Holiday::city('barcelona', 'es-ct', fixed: [Holiday::fixed('09-24', HolidayDay::laMerce, 'La Mercè')]),
                Holiday::city('andorra-like', fixed: [Holiday::fixed('09-08', 'meritxell', 'Meritxell')]),
            ],
        );

        $this->assertSame([
            'all|all|2026-01-01|new_year|Año Nuevo',
            'all|all|2026-04-03|good_friday|Viernes Santo',
            'es-ct|all|2026-04-06|easter_monday|Lunes de Pascua',
            'es-ct|barcelona|2026-09-24|la_merce|La Mercè',
            'all|andorra-like|2026-09-08|meritxell|Meritxell',
        ], $this->rows($country, 2026));
    }

    public function test_compilation_metadata(): void
    {
        $result = (new HolidayCalculator())->calculate(Holiday::country('es'), 2026);

        $this->assertSame([2026], $result->years);
        $this->assertSame(['es'], $result->countries);
        $this->assertSame([], $result->holidays);
        $this->assertFalse($result->hasWarnings());
    }

    public function test_sunday_fixed_holiday_is_dropped_and_warned(): void
    {
        $country = Holiday::country('es', national: Holiday::national(fixed: [
            Holiday::fixed('11-01', HolidayDay::allSaintsDay, 'Todos los Santos'), // domingo en 2026
            Holiday::fixed('12-08', HolidayDay::immaculateConception, 'Inmaculada'),
        ]));

        $result = (new HolidayCalculator())->calculate($country, 2026);

        $this->assertSame(['2026-12-08'], array_map(fn ($h) => $h->date, $result->holidays));
        $this->assertCount(1, $result->warnings);

        $warning = $result->warnings[0];
        $this->assertSame('es', $warning->country);
        $this->assertSame(HolidayScope::country, $warning->scope);
        $this->assertSame('es', $warning->key);
        $this->assertSame('all_saints_day', $warning->code);
        $this->assertSame('2026-11-01', $warning->date);
        $this->assertSame(2026, $warning->year);
        $this->assertStringContainsString('domingo', $warning->message());
        $this->assertSame('es:country:es:all_saints_day:2026', $warning->id());
    }

    public function test_exception_without_new_date_acknowledges_sunday(): void
    {
        $country = Holiday::country('es', national: Holiday::national(
            fixed: [Holiday::fixed('11-01', HolidayDay::allSaintsDay, 'Todos los Santos')],
            yearly_exceptions: [Holiday::yearException(year: 2026, code: HolidayDay::allSaintsDay)],
        ));

        $result = (new HolidayCalculator())->calculate($country, 2026);

        $this->assertSame([], $result->holidays);
        $this->assertSame([], $result->warnings);
    }

    public function test_exception_moves_holiday_and_keeps_text(): void
    {
        $country = Holiday::country('es', cities: [Holiday::city(
            key: 'barcelona',
            region: 'es-ct',
            fixed: [Holiday::fixed('09-24', HolidayDay::laMerce, 'La Mercè')],
            yearly_exceptions: [
                Holiday::yearException(year: 2028, code: HolidayDay::laMerce, newDate: '2028-09-25'),
                Holiday::yearException(year: 2029, code: HolidayDay::laMerce, newDate: '09-25', text: 'La Mercè (trasladado)'),
            ],
        )]);

        $this->assertSame(['es-ct|barcelona|2028-09-25|la_merce|La Mercè (moved)'], $this->rows($country, 2028));
        $this->assertSame(['es-ct|barcelona|2029-09-25|la_merce|La Mercè (trasladado)'], $this->rows($country, 2029));
        $this->assertSame(['es-ct|barcelona|2027-09-24|la_merce|La Mercè'], $this->rows($country, 2027));
        $this->assertSame([], (new HolidayCalculator())->calculate($country, 2028)->warnings);
    }

    public function test_exception_can_cancel_a_non_sunday_holiday(): void
    {
        $country = Holiday::country('es', national: Holiday::national(
            easter_holidays: [Holiday::easter(HolidayEaster::goodFriday, 'Viernes Santo')],
            yearly_exceptions: [Holiday::yearException(year: 2026, code: 'good_friday')],
        ));

        $this->assertSame([], $this->rows($country, 2026));
        $this->assertCount(1, $this->rows($country, 2027));
    }

    public function test_region_exception_for_inherited_national_holiday(): void
    {
        $country = Holiday::country(
            country: 'es',
            national: Holiday::national(
                fixed: [Holiday::fixed('11-01', HolidayDay::allSaintsDay, 'Todos los Santos')],
                yearly_exceptions: [Holiday::yearException(year: 2026, code: HolidayDay::allSaintsDay)],
            ),
            regions: [Holiday::region('es-md', yearly_exceptions: [
                Holiday::yearException(year: 2026, code: HolidayDay::allSaintsDay, newDate: '2026-11-02'),
            ])],
        );

                $this->assertSame(['es-md|all|2026-11-02|all_saints_day|Todos los Santos (moved)'], $this->rows($country, 2026));
    }

    public function test_city_exception_inherits_text_from_region(): void
    {
        $country = Holiday::country(
            country: 'es',
            regions: [Holiday::region('es-ct', fixed: [Holiday::fixed('12-26', HolidayDay::stStephenDay, 'Sant Esteve')])],
            cities: [Holiday::city('barcelona', 'es-ct', yearly_exceptions: [
                Holiday::yearException(year: 2027, code: HolidayDay::stStephenDay, newDate: '2027-12-27'),
                Holiday::yearException(year: 2027, code: 'papal_visit', newDate: '2027-06-01'),
            ])],
        );

        $rows = $this->rows($country, 2027);

        $this->assertContains('es-ct|barcelona|2027-12-27|st_stephen_day|Sant Esteve (moved)', $rows);
        $this->assertContains('es-ct|barcelona|2027-06-01|papal_visit|Papal visit', $rows);
    }

    public function test_exception_without_date_for_unknown_code_is_ignored(): void
    {
        $country = Holiday::country('es', national: Holiday::national(yearly_exceptions: [Holiday::yearException(year: 2026, code: 'nothing')]));

        $this->assertSame([], $this->rows($country, 2026));
    }

    public function test_easter_holidays_on_sunday_are_kept(): void
    {
        $country = Holiday::country('de', national: Holiday::national(easter_holidays: [Holiday::easter(HolidayEaster::easterSunday, 'Ostersonntag')]));

        $result = (new HolidayCalculator())->calculate($country, 2026);

        $this->assertSame(['all|all|2026-04-05|easter_sunday|Ostersonntag'], $this->rows($country, 2026));
        $this->assertSame([], $result->warnings);
    }

    public function test_moved_holiday_on_sunday_is_kept(): void
    {
        $country = Holiday::country('es', national: Holiday::national(
            fixed: [Holiday::fixed('01-01', HolidayDay::newYear, 'Año Nuevo')],
            yearly_exceptions: [Holiday::yearException(year: 2026, code: HolidayDay::newYear, newDate: '2026-01-04')],
        ));

        $this->assertSame(['all|all|2026-01-04|new_year|Año Nuevo (moved)'], $this->rows($country, 2026));
    }

    public function test_texts_are_optional_and_translated_by_code(): void
    {
        $country = Holiday::country(
            country: 'es',
            national: Holiday::national(
                fixed: [
                    Holiday::fixed('01-01', HolidayDay::newYear),
                    Holiday::fixed('01-06', HolidayDay::threeKingsDay),
                    Holiday::fixed('03-03', 'fiesta_mayor'),
                ],
                easter_holidays: [
                    Holiday::easter(HolidayEaster::goodFriday),
                    Holiday::easter(HolidayEaster::easterMonday, code: 'own_easter_code'),
                ],
                yearly_exceptions: [Holiday::yearException(year: 2026, code: HolidayDay::threeKingsDay, newDate: '01-07')],
            ),
        );

        $result = (new HolidayCalculator())->calculate($country, 2026)->holidays;

        $this->assertSame([
            "all|all|2026-01-01|new_year|New Year's Day",
            'all|all|2026-01-07|three_kings_day|Epiphany (moved)',
            'all|all|2026-03-03|fiesta_mayor|Fiesta mayor',
            'all|all|2026-04-03|good_friday|Good Friday',
            'all|all|2026-04-06|own_easter_code|Easter Monday',
        ], $this->rows($country, 2026));

        $this->assertSame([false, false, false, false], array_map(fn ($h) => $h->customName, array_slice($result, 0, 4)));
        $this->assertFalse($result[0]->moved);
        $this->assertTrue($result[1]->moved);
        $this->assertTrue($result[4]->customName); // Traducido por el enum de Pascua: no se puede traducir por su code
    }

    public function test_custom_translator_and_moved_suffix(): void
    {
        $translator = new DefaultHolidayTranslator(['new_year' => 'Año Nuevo', 'la_merce' => 'La Mercè'], ':name (trasladado)');

        $country = Holiday::country(
            country: 'es',
            national: Holiday::national(fixed: [Holiday::fixed('01-01', HolidayDay::newYear)]),
            regions: [Holiday::region('es-md', yearly_exceptions: [
                Holiday::yearException(year: 2028, code: HolidayDay::newYear, newDate: '2028-01-03'),
                Holiday::yearException(year: 2028, code: 'new_local', newDate: '2028-05-05'),
            ])],
            cities: [Holiday::city('barcelona', 'es-ct',
                fixed: [Holiday::fixed('09-24', HolidayDay::laMerce, 'Mercè (texto propio)')],
                yearly_exceptions: [Holiday::yearException(year: 2028, code: HolidayDay::laMerce, newDate: '2028-09-25')],
            )],
        );

        $holidays = (new HolidayCalculator($translator))->calculate($country, 2028)->holidays;
        $byDate = [];
        foreach ($holidays as $h) {
            $byDate[$h->date] = [$h->name, $h->moved, $h->customName];
        }

        $this->assertSame(['Año Nuevo (trasladado)', true, false], $byDate['2028-01-03']); // heredado = traslado
        $this->assertSame(['New local', false, false], $byDate['2028-05-05']);              // code nuevo = festivo nuevo
        $this->assertSame(['Mercè (texto propio) (trasladado)', true, true], $byDate['2028-09-25']);
    }

    public function test_sunday_warning_uses_translated_text(): void
    {
        $country = Holiday::country('es', national: Holiday::national(fixed: [Holiday::fixed('11-01', HolidayDay::allSaintsDay)]));

        $warnings = (new HolidayCalculator())->calculate($country, 2026)->warnings;

        $this->assertSame("All Saints' Day", $warnings[0]->text);
    }

    public function test_february_29_only_on_leap_years(): void
    {
        $country = Holiday::country('xx', national: Holiday::national(fixed: [Holiday::fixed('02-29', 'leap', 'Leap')]));

        $this->assertSame(['all|all|2028-02-29|leap|Leap'], $this->rows($country, 2028));
        $this->assertSame([], $this->rows($country, 2027));
    }

    public function test_same_date_in_same_level_keeps_first(): void
    {
        $country = Holiday::country('xx', national: Holiday::national(fixed: [
            Holiday::fixed('03-03', 'a', 'A'),
            Holiday::fixed('03-03', 'b', 'B'),
        ]));

        $this->assertSame(['all|all|2026-03-03|a|A'], $this->rows($country, 2026));
    }

    public function test_warnings_per_level(): void
    {
        $country = Holiday::country(
            country: 'es',
            regions: [Holiday::region('es-ct', fixed: [Holiday::fixed('06-24', HolidayDay::santJoan, 'Sant Joan')])],
            cities: [Holiday::city('barcelona', 'es-ct', fixed: [Holiday::fixed('09-24', HolidayDay::laMerce, 'La Mercè')])],
        );

        $calculator = new HolidayCalculator();

        $w2029 = $calculator->calculate($country, 2029)->warnings;
        $this->assertCount(1, $w2029);
        $this->assertSame(HolidayScope::region, $w2029[0]->scope);
        $this->assertSame('es-ct', $w2029[0]->key);

        $w2028 = $calculator->calculate($country, 2028)->warnings;
        $this->assertCount(1, $w2028);
        $this->assertSame(HolidayScope::city, $w2028[0]->scope);
        $this->assertSame('barcelona', $w2028[0]->key);
    }
}
