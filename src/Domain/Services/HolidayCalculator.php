<?php

declare(strict_types=1);

namespace Thehouseofel\Holidays\Domain\Services;

use Thehouseofel\Holidays\Domain\Definition\CountryDefinition;
use Thehouseofel\Holidays\Domain\Definition\ScopeDefinition;
use Thehouseofel\Holidays\Domain\Enums\HolidayScope;
use Thehouseofel\Holidays\Domain\Objects\HolidayCompilation;
use Thehouseofel\Holidays\Domain\Objects\ResolvedHoliday;
use Thehouseofel\Holidays\Domain\Objects\SundayHolidayWarning;
use Thehouseofel\Holidays\Domain\Support\Dates;

/**
 * Calcula los festivos de un país para un año a partir de sus definiciones.
 *
 * Reglas por nivel (nacional, región y ciudad):
 *  1. Festivos fijos ('MM-DD') y de Pascua.
 *  2. Se aplican las yearExceptions del año (traslado, anulación o festivo nuevo).
 *  3. Los festivos fijos que caen en domingo (y no se han trasladado) se descartan. Si además
 *     no hay ninguna yearException con su code en ese nivel y año se genera un aviso.
 */
final class HolidayCalculator
{
    public function calculate(CountryDefinition $country, int $year): HolidayCompilation
    {
        $holidays = [];
        $warnings = [];
        $all = ResolvedHoliday::ALL;
        $nationalTexts = $country->national->texts();

        $this->resolveScope(
            $country->national, $year, [], $country->code, HolidayScope::country, $country->code, $all, $all, $holidays, $warnings,
        );

        foreach ($country->regions as $region) {
            $this->resolveScope(
                $region, $year, $nationalTexts, $country->code, HolidayScope::region, $region->key, $region->key, $all, $holidays, $warnings,
            );
        }

        foreach ($country->cities as $city) {
            $inherited = ($country->region($city->region)?->texts() ?? []) + $nationalTexts;
            $this->resolveScope(
                $city, $year, $inherited, $country->code, HolidayScope::city, $city->key, $city->region ?? $all, $city->key, $holidays, $warnings,
            );
        }

        return new HolidayCompilation($holidays, $warnings, [$year], [$country->code]);
    }

    /**
     * @param array<string, string>  $inheritedTexts code => text de niveles superiores
     * @param ResolvedHoliday[]      $holidays
     * @param SundayHolidayWarning[] $warnings
     */
    private function resolveScope(
        ScopeDefinition $definition,
        int $year,
        array $inheritedTexts,
        string $country,
        HolidayScope $scope,
        string $key,
        string $region,
        string $city,
        array &$holidays,
        array &$warnings,
    ): void {
        /** @var array<string, array{date: string, text: string, fixed: bool, moved: bool}> $entries */
        $entries = [];

        foreach ($definition->fixedHolidays() as $fixed) {
            $date = $fixed->dateFor($year);
            if ($date !== null) {
                $entries[$fixed->code] = ['date' => $date, 'text' => $fixed->text, 'fixed' => true, 'moved' => false];
            }
        }

        foreach ($definition->easter() as $easter) {
            $entries[$easter->code] = ['date' => $easter->dateFor($year), 'text' => $easter->text, 'fixed' => false, 'moved' => false];
        }

        $exceptions = $definition->exceptionsFor($year);

        foreach ($exceptions as $code => $exception) {
            if (isset($entries[$code])) {
                if ($exception->newDate === null) {
                    unset($entries[$code]);
                    continue;
                }
                $entries[$code] = [
                    'date'  => $exception->newDate,
                    'text'  => $exception->text ?? $entries[$code]['text'],
                    'fixed' => $entries[$code]['fixed'],
                    'moved' => true,
                ];
                continue;
            }

            if ($exception->newDate !== null) {
                $entries[$code] = [
                    'date'  => $exception->newDate,
                    'text'  => $exception->text ?? $inheritedTexts[$code] ?? $code,
                    'fixed' => false,
                    'moved' => true,
                ];
            }
        }

        $byDate = [];
        foreach ($entries as $code => $entry) {
            if ($entry['fixed'] && !$entry['moved'] && Dates::isSunday($entry['date'])) {
                if (!isset($exceptions[$code])) {
                    $warnings[] = new SundayHolidayWarning($country, $scope, $key, (string) $code, $entry['date'], $year, $entry['text']);
                }
                continue;
            }

            // Si dos festivos del mismo nivel coinciden en fecha se conserva el primero
            $byDate[$entry['date']] ??= new ResolvedHoliday($country, $region, $city, $entry['date'], $year, (string) $code, $entry['text']);
        }

        ksort($byDate);

        foreach ($byDate as $holiday) {
            $holidays[] = $holiday;
        }
    }
}
