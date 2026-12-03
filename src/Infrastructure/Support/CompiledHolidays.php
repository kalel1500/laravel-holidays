<?php

declare(strict_types=1);

namespace Thehouseofel\Holidays\Infrastructure\Support;

use Illuminate\Filesystem\Filesystem;
use Thehouseofel\Holidays\Domain\Objects\HolidayCompilation;
use Thehouseofel\Holidays\Domain\Objects\ResolvedHoliday;

/**
 * Fichero PHP generado por `php artisan holidays:cache` (por defecto bootstrap/cache/holidays.php).
 * Al ser un array PHP plano lo aprovecha OPcache, igual que config:cache.
 */
class CompiledHolidays
{
    /** @var array{generated_at: string, years: int[], countries: string[], holidays: array<string, array<int, array[]>>}|null|false */
    private array|null|false $data = null;

    public function __construct(
        private readonly Filesystem $files,
        private readonly string $path,
    ) {
    }

    public function path(): string
    {
        return $this->path;
    }

    public function exists(): bool
    {
        return $this->files->exists($this->path);
    }

    public function write(HolidayCompilation $compilation): void
    {
        $grouped = [];
        foreach ($compilation->countries as $country) {
            foreach ($compilation->years as $year) {
                $grouped[$country][$year] = [];
            }
        }
        foreach ($compilation->holidays as $holiday) {
            $grouped[$holiday->country][$holiday->year][] = $holiday->toArray();
        }

        $data = [
            'generated_at' => date(DATE_ATOM),
            'years'        => $compilation->years,
            'countries'    => $compilation->countries,
            'holidays'     => $grouped,
        ];

        $this->files->ensureDirectoryExists(dirname($this->path));
        $this->files->replace($this->path, '<?php return ' . var_export($data, true) . ';' . PHP_EOL);
        $this->data = null;
    }

    public function delete(): bool
    {
        $this->data = null;

        return !$this->exists() || $this->files->delete($this->path);
    }

    public function covers(string $country, int $year): bool
    {
        $data = $this->load();

        return $data !== false && isset($data['holidays'][$country][$year]);
    }

    /**
     * @return ResolvedHoliday[]
     */
    public function holidays(string $country, int $year): array
    {
        $data = $this->load();

        return array_map(
            fn (array $row) => ResolvedHoliday::fromArray($row),
            $data === false ? [] : ($data['holidays'][$country][$year] ?? []),
        );
    }

    public function forget(): void
    {
        $this->data = null;
    }

    private function load(): array|false
    {
        if ($this->data === null) {
            $this->data = $this->exists() ? (require $this->path) : false;
        }

        return $this->data;
    }
}
