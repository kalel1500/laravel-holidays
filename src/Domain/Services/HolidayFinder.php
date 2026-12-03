<?php

declare(strict_types=1);

namespace Thehouseofel\Holidays\Domain\Services;

use DateTimeImmutable;
use DateTimeInterface;
use Thehouseofel\Holidays\Domain\Contracts\Clock;
use Thehouseofel\Holidays\Domain\Contracts\HolidayRepository;
use Thehouseofel\Holidays\Domain\Contracts\HolidayTranslator;
use Thehouseofel\Holidays\Domain\HolidaySettings;
use Thehouseofel\Holidays\Domain\Objects\HolidayQuery;
use Thehouseofel\Holidays\Domain\Objects\ResolvedHoliday;
use Thehouseofel\Holidays\Domain\Support\Dates;
use Thehouseofel\Holidays\Domain\Support\DefaultHolidayTranslator;

/**
 * Consulta de festivos aplicando la jerarquía nacional → región → ciudad.
 */
final class HolidayFinder
{
    private readonly HolidayTranslator $translator;

    public function __construct(
        private readonly HolidayRepository $repository,
        private readonly HolidaySettings $settings,
        private readonly Clock $clock,
        ?HolidayTranslator $translator = null,
    ) {
        $this->translator = $translator ?? new DefaultHolidayTranslator();
    }

    /**
     * Reglas de normalización:
     * - Sin país, región ni ciudad → se usan los valores por defecto (país, región y ciudad).
     * - Con región/ciudad pero sin país → el país se deduce de la región ISO ('de-bw' → 'de') o se usa el de por defecto.
     * - Con país explícito → solo se aplican la región/ciudad indicadas (sin valores por defecto).
     * - Años: $years → $year → año actual.
     *
     * @param int[]|null $years
     */
    public function query(
        ?string $country = null,
        ?int $year = null,
        ?array $years = null,
        ?string $region = null,
        ?string $city = null,
    ): HolidayQuery {
        $country = self::clean($country);
        $region = self::clean($region);
        $city = $this->settings->resolveCity($city);

        if ($country === null && $region === null && $city === null) {
            $country = $this->settings->defaultCountry;
            $region = $this->settings->defaultRegion;
            $city = $this->settings->resolveCity($this->settings->defaultCity);
        } elseif ($country === null) {
            $country = $region !== null && preg_match('/^([a-z]{2,3})-/', $region, $m)
                ? $m[1]
                : $this->settings->defaultCountry;
        }

        $targetYears = $years !== null && $years !== []
            ? $years
            : [$year ?? (int) $this->clock->now()->format('Y')];
        $targetYears = array_values(array_unique(array_map('intval', $targetYears)));
        sort($targetYears);

        return new HolidayQuery($country, $region, $city, $targetYears);
    }

    /**
     * @return ResolvedHoliday[] Ordenados por fecha, sin fechas repetidas y con el nombre en el idioma actual.
     */
    public function find(HolidayQuery $query): array
    {
        return array_map(
            fn (ResolvedHoliday $holiday) => $holiday->translate($this->translator),
            $this->search($query),
        );
    }

    /**
     * @return string[] Fechas 'Y-m-d'
     */
    public function dates(HolidayQuery $query): array
    {
        return array_map(fn (ResolvedHoliday $h) => $h->date, $this->search($query));
    }

    /**
     * @return ResolvedHoliday[]
     */
    private function search(HolidayQuery $query): array
    {
        $rows = [];
        foreach ($query->years as $year) {
            foreach ($this->repository->searchByCountryAndYear($query->country, $year) as $row) {
                $rows[] = $row;
            }
        }

        $region = $query->region;
        if ($query->city !== null && $region === null) {
            foreach ($rows as $row) {
                if ($row->city === $query->city && $row->region !== ResolvedHoliday::ALL) {
                    $region = $row->region;
                    break;
                }
            }

            $region ??= $this->repository->regionOfCity($query->country, $query->city);
        }

        $byDate = [];
        foreach ($rows as $row) {
            if ($this->matches($row, $region, $query->city)) {
                $byDate[$row->date] ??= $row;
            }
        }

        ksort($byDate);

        return array_values($byDate);
    }

    public function isHoliday(
        DateTimeInterface|string $date,
        ?string $country = null,
        ?string $region = null,
        ?string $city = null,
    ): bool {
        $day = $this->toDay($date);
        $query = $this->query($country, Dates::year($day), null, $region, $city);

        return in_array($day, $this->dates($query), true);
    }

    private function matches(ResolvedHoliday $row, ?string $region, ?string $city): bool
    {
        $all = ResolvedHoliday::ALL;

        if ($row->region === $all && $row->city === $all) {
            return true;
        }

        if ($region !== null && $region !== $all && $row->region === $region && $row->city === $all) {
            return true;
        }

        return $city !== null && $row->city === $city;
    }

    private function toDay(DateTimeInterface|string $date): string
    {
        if ($date instanceof DateTimeInterface) {
            return $date->format('Y-m-d');
        }

        $date = trim($date);

        return Dates::isValidDate(substr($date, 0, 10))
            ? substr($date, 0, 10)
            : (new DateTimeImmutable($date))->format('Y-m-d');
    }

    private static function clean(?string $value): ?string
    {
        return $value === null || trim($value) === '' ? null : strtolower(trim($value));
    }
}
