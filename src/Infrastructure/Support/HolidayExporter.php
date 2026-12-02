<?php

declare(strict_types=1);

namespace Thehouseofel\Holidays\Infrastructure\Support;

use Illuminate\Support\Carbon;

class HolidayExporter
{
    private const EASTER_OFFSETS = [
        'maundy_thursday' => -3, // Jueves Santo
        'good_friday'     => -2, // Viernes Santo
        'easter_monday'   => 1,  // Lunes de Pascua
        'ascension_day'   => 39, // Ascensión
        'whit_monday'     => 50, // Segunda Pascua / Pentecostés
        'corpus_christi'  => 60, // Corpus Christi
    ];

    public function export()
    {
        $tz = config('app.timezone');
        $currentYear = now($tz)->year;
        $years = [$currentYear, $currentYear + 1];
        $rows = [];

        foreach (config('holidays.enabled_countries', []) as $countryCode) {
            $countryCode = strtolower($countryCode);
            $countryConfig = config("holidays.$countryCode");

            if (!$countryConfig) {
                continue;
            }

            foreach ($years as $year) {
                // 1. Nivel Nacional (region = 'all', city = 'all')
                foreach ($this->resolveDates($countryConfig, $year, $tz) as $date => $name) {
                    $rows[] = [$countryCode, 'all', 'all', $date, $year, $name];
                }

                // 2. Nivel Comunidad Autónoma / Región (city = 'all')
                foreach ($countryConfig['regions'] ?? [] as $regionCode => $regionConfig) {
                    $regionCode = strtolower($regionCode);
                    foreach ($this->resolveDates($regionConfig, $year, $tz) as $date => $name) {
                        $rows[] = [$countryCode, $regionCode, 'all', $date, $year, $name];
                    }
                }

                // 3. Nivel Ciudad
                foreach ($countryConfig['cities'] ?? [] as $cityCode => $cityConfig) {
                    $regionCode = strtolower($cityConfig['region']);
                    $cityCode = strtolower($cityCode);
                    foreach ($this->resolveDates($cityConfig, $year, $tz) as $date => $name) {
                        $rows[] = [$countryCode, $regionCode, $cityCode, $date, $year, $name];
                    }
                }
            }
        }

        $csvPath = config('holidays.export_csv_path');
        $directory = dirname($csvPath);

        if (!is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        $fp = fopen($csvPath, 'w');
        fputcsv($fp, ['country', 'region', 'city', 'date', 'year', 'name'], ';');

        foreach ($rows as $row) {
            fputcsv($fp, $row, ';');
        }

        fclose($fp);
    }

    private function resolveDates(array $rules, int $year, string $tz): array
    {
        $dates = [];

        // 1. Festivos fijos (se descartan automáticamente si caen en domingo)
        foreach ($rules['fixed'] ?? [] as $monthDay => $name) {
            $date = Carbon::parse("$year-$monthDay", $tz);
            if (!$date->isSunday()) {
                $dates[$date->format('Y-m-d')] = $name;
            }
        }

        // 2. Festivos móviles calculados desde el Domingo de Pascua
        $easter = Carbon::createFromTimestamp(easter_date($year), $tz);
        foreach ($rules['easter_holidays'] ?? [] as $holidayKey => $name) {
            if (isset(self::EASTER_OFFSETS[$holidayKey])) {
                $offset = self::EASTER_OFFSETS[$holidayKey];
                $dates[$easter->copy()->addDays($offset)->format('Y-m-d')] = $name;
            }
        }

        // 3. Excepciones anuales / traslados manuales
        foreach ($rules['yearly_exceptions'][$year] ?? [] as $exceptionDate => $name) {
            $dates[$exceptionDate] = $name;
        }

        ksort($dates);

        return $dates;
    }
}