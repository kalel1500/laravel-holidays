<?php

declare(strict_types=1);

namespace Thehouseofel\Holidays\Domain\Services;

use Thehouseofel\Holidays\Domain\Contracts\HolidayTranslator;
use Thehouseofel\Holidays\Domain\Definition\CountryDefinition;
use Thehouseofel\Holidays\Domain\Definition\ScopeDefinition;
use Thehouseofel\Holidays\Domain\Enums\HolidayScope;
use Thehouseofel\Holidays\Domain\Objects\HolidayCompilation;
use Thehouseofel\Holidays\Domain\Objects\ResolvedHoliday;
use Thehouseofel\Holidays\Domain\Objects\SundayHolidayWarning;
use Thehouseofel\Holidays\Domain\Support\Dates;
use Thehouseofel\Holidays\Domain\Support\DefaultHolidayTranslator;

/**
 * Calcula los festivos de un país para un año a partir de sus definiciones.
 *
 * Reglas por nivel (nacional, región y ciudad):
 *  1. Festivos fijos ('MM-DD') y de Pascua.
 *  2. Se aplican las yearExceptions del año (traslado, anulación o festivo nuevo).
 *  3. Los festivos fijos que caen en domingo (y no se han trasladado) se descartan. Si además
 *     no hay ninguna yearException con su code en ese nivel y año se genera un aviso.
 *
 * Textos: el "text" definido explícitamente o, si no hay, la traducción del code. Los traslados
 * sin texto propio añaden automáticamente el sufijo "(trasladado)".
 */
final class HolidayCalculator
{
    private readonly HolidayTranslator $translator;

    public function __construct(?HolidayTranslator $translator = null)
    {
        $this->translator = $translator ?? new DefaultHolidayTranslator();
    }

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
     * @param array<string, array{text: ?string, fallback: ?string}> $inheritedTexts code => texto de niveles superiores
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
        /** @var array<string, array{date: string, text: ?string, fallback: ?string, final: bool, fixed: bool, moved: bool}> $entries */
        $entries = [];
        $texts = $definition->texts();

        foreach ($definition->fixedHolidays() as $fixed) {
            $date = $fixed->dateFor($year);
            if ($date !== null) {
                $entries[$fixed->code] = ['date' => $date, 'fixed' => true, 'moved' => false, 'final' => false] + $texts[$fixed->code];
            }
        }

        foreach ($definition->easter() as $easter) {
            $entries[$easter->code] = ['date' => $easter->dateFor($year), 'fixed' => false, 'moved' => false, 'final' => false] + $texts[$easter->code];
        }

        $exceptions = $definition->exceptionsFor($year);

        foreach ($exceptions as $code => $exception) {
            if (isset($entries[$code])) {
                if ($exception->newDate === null) {
                    unset($entries[$code]);
                    continue;
                }
                $entries[$code]['date'] = $exception->newDate;
                $entries[$code]['moved'] = true;
                if ($exception->text !== null) {
                    $entries[$code]['text'] = $exception->text;
                    $entries[$code]['final'] = true;
                }
                continue;
            }

            if ($exception->newDate !== null) {
                // Code heredado de un nivel superior = traslado; code nuevo = festivo nuevo
                $inherited = $inheritedTexts[$code] ?? null;
                $entries[$code] = [
                    'date'     => $exception->newDate,
                    'text'     => $exception->text ?? $inherited['text'] ?? null,
                    'fallback' => $inherited['fallback'] ?? null,
                    'final'    => $exception->text !== null,
                    'fixed'    => false,
                    'moved'    => $inherited !== null,
                ];
            }
        }

        $byDate = [];
        foreach ($entries as $code => $entry) {
            $code = (string) $code;

            if ($entry['fixed'] && !$entry['moved'] && Dates::isSunday($entry['date'])) {
                if (!isset($exceptions[$code])) {
                    $warnings[] = new SundayHolidayWarning($country, $scope, $key, $code, $entry['date'], $year, $this->name($code, $entry)[0]);
                }
                continue;
            }

            [$name, $custom] = $this->name($code, $entry);

            // Si dos festivos del mismo nivel coinciden en fecha se conserva el primero
            $byDate[$entry['date']] ??= new ResolvedHoliday($country, $region, $city, $entry['date'], $year, $code, $name, $entry['moved'], $custom);
        }

        ksort($byDate);

        foreach ($byDate as $holiday) {
            $holidays[] = $holiday;
        }
    }

    /**
     * @param array{text: ?string, fallback: ?string, final: bool, moved: bool} $entry
     * @return array{0: string, 1: bool} [nombre, es personalizado]
     */
    private function name(string $code, array $entry): array
    {
        if ($entry['final']) {
            return [(string) $entry['text'], true];
        }

        $custom = $entry['text'] !== null;
        $text = $entry['text']
            ?? $this->translator->text($code)
            ?? ($entry['fallback'] !== null ? $this->translator->text($entry['fallback']) : null);

        if ($text === null) {
            $text = ucfirst(str_replace('_', ' ', $code));
        } elseif (!$custom && $this->translator->text($code) === null) {
            // Traducido con el enum de Pascua (code propio): no se puede volver a traducir por code
            $custom = true;
        }

        return [$entry['moved'] ? $this->translator->moved($text) : $text, $custom];
    }
}
