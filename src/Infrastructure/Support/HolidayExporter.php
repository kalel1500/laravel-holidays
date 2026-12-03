<?php

declare(strict_types=1);

namespace Thehouseofel\Holidays\Infrastructure\Support;

use Illuminate\Filesystem\Filesystem;
use RuntimeException;
use Thehouseofel\Holidays\Domain\Contracts\HolidayTranslator;
use Thehouseofel\Holidays\Domain\Objects\HolidayCompilation;
use Thehouseofel\Holidays\Domain\Services\HolidayCompiler;
use Thehouseofel\Holidays\Domain\Support\DefaultHolidayTranslator;

/**
 * Exporta los festivos compilados a un CSV (para cargarlo en el DWH).
 * La lógica de negocio está en HolidayCompiler; aquí solo se escribe el fichero.
 */
class HolidayExporter
{
    public const COLUMNS = ['country', 'region', 'city', 'date', 'year', 'code', 'name', 'moved', 'custom_name'];

    public function __construct(
        private readonly HolidayCompiler $compiler,
        private readonly Filesystem $files,
        private readonly SundayWarningReporter $reporter,
        private readonly string $path,
        private readonly string $delimiter = ';',
        private readonly HolidayTranslator $translator = new DefaultHolidayTranslator(),
        private readonly ?string $locale = null,
    ) {
    }

    /**
     * @param int[]|null $years Null = años configurados (por defecto actual y siguiente).
     */
    public function export(?string $path = null, ?array $years = null): HolidayCompilation
    {
        $path ??= $this->path;
        $compilation = $this->compiler->compile($years);

        $this->files->ensureDirectoryExists(dirname($path));

        $tmp = $path . '.tmp';
        $handle = fopen($tmp, 'w');

        if ($handle === false) {
            throw new RuntimeException("No se puede escribir el fichero de festivos en '$path'.");
        }

        try {
            fputcsv($handle, self::COLUMNS, $this->delimiter, '"', '\\');
            foreach ($compilation->holidays as $holiday) {
                $row = $holiday->translate($this->translator, $this->locale)->toArray();
                $row['moved'] = (int) $row['moved'];
                $row['custom_name'] = (int) $row['custom_name'];
                fputcsv($handle, array_values($row), $this->delimiter, '"', '\\');
            }
        } finally {
            fclose($handle);
        }

        // Escritura atómica: el DWH nunca lee un fichero a medias
        $this->files->move($tmp, $path);

        $this->reporter->report($compilation->warnings, 'export');

        return $compilation;
    }

    public function path(): string
    {
        return $this->path;
    }
}
