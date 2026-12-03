<?php

declare(strict_types=1);

namespace Thehouseofel\Holidays;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\ServiceProvider;
use InvalidArgumentException;
use Thehouseofel\Holidays\Domain\Contracts\Clock;
use Thehouseofel\Holidays\Domain\Contracts\HolidayRepository;
use Thehouseofel\Holidays\Domain\Contracts\HolidayTranslator;
use Thehouseofel\Holidays\Domain\Definition\DefinitionRegistry;
use Thehouseofel\Holidays\Domain\Exceptions\InvalidHolidayDefinition;
use Thehouseofel\Holidays\Domain\HolidaySettings;
use Thehouseofel\Holidays\Domain\Services\HolidayCalculator;
use Thehouseofel\Holidays\Domain\Services\HolidayCompiler;
use Thehouseofel\Holidays\Domain\Services\HolidayFinder;
use Thehouseofel\Holidays\Domain\Support\DefaultHolidayTranslator;
use Thehouseofel\Holidays\Infrastructure\Console\Commands\HolidaysCacheCommand;
use Thehouseofel\Holidays\Infrastructure\Console\Commands\HolidaysCheckCommand;
use Thehouseofel\Holidays\Infrastructure\Console\Commands\HolidaysClearCommand;
use Thehouseofel\Holidays\Infrastructure\Console\Commands\HolidaysExportCommand;
use Thehouseofel\Holidays\Infrastructure\Repositories\CachedHolidayRepository;
use Thehouseofel\Holidays\Infrastructure\Repositories\DefinitionHolidayRepository;
use Thehouseofel\Holidays\Infrastructure\Repositories\Eloquent\EloquentHolidayRepository;
use Thehouseofel\Holidays\Infrastructure\Support\CompiledHolidays;
use Thehouseofel\Holidays\Infrastructure\Support\HolidayExporter;
use Thehouseofel\Holidays\Infrastructure\Support\HolidaysManager;
use Thehouseofel\Holidays\Infrastructure\Support\LaravelClock;
use Thehouseofel\Holidays\Infrastructure\Support\LaravelHolidayTranslator;
use Thehouseofel\Holidays\Infrastructure\Support\SundayWarningReporter;

class HolidaysServiceProvider extends ServiceProvider
{
    public array $singletons = [
        HolidayCalculator::class => HolidayCalculator::class,
        HolidayCompiler::class   => HolidayCompiler::class,
        HolidayFinder::class     => HolidayFinder::class,
        HolidaysManager::class   => HolidaysManager::class,
    ];

    public function register(): void
    {
        if (! defined('KHOLIDAYS_PATH')) {
            define('KHOLIDAYS_PATH', realpath(__DIR__ . '/../'));
        }

        // Solo hace falta publicar la config si se quiere sobrescribir algún valor
        $this->mergeConfigFrom(KHOLIDAYS_PATH . '/config/holidays.php', 'holidays');

        $this->app->singleton(HolidaySettings::class, fn (Application $app) => HolidaySettings::fromArray($app['config']->get('holidays', [])));

        $this->app->singleton(Clock::class, fn (Application $app) => new LaravelClock($app['config']->get('app.timezone')));

        $this->app->singleton(DefinitionRegistry::class, function (Application $app) {
            $registry = new DefinitionRegistry();

            foreach ((array) $app['config']->get('holidays.package_definitions', []) as $country) {
                $registry->registerDefaults(fn () => self::packageDefinition((string) $country));
            }

            return $registry;
        });
        $this->app->alias(DefinitionRegistry::class, 'thehouseofel.holiday');

        $this->app->singleton(CompiledHolidays::class, fn (Application $app) => new CompiledHolidays(
            $app->make(Filesystem::class),
            $app['config']->get('holidays.compiled_path') ?: $app->bootstrapPath('cache/holidays.php'),
        ));

        $this->app->singleton(SundayWarningReporter::class, function (Application $app) {
            $config = $app['config'];
            $channel = $config->get('holidays.warnings.log_channel');

            return new SundayWarningReporter(
                $channel ? $app['log']->channel($channel) : $app['log'],
                $app['events'],
                $app['cache']->store($config->get('holidays.cache.store')),
                $app->make(Clock::class),
                (bool) $config->get('holidays.warnings.enabled', true),
                (bool) $config->get('holidays.warnings.report_on_read', true),
                (string) $config->get('holidays.cache.prefix', 'holidays'),
            );
        });

        $this->app->singleton(HolidayTranslator::class, fn (Application $app) => new LaravelHolidayTranslator(
            $app['translator'],
            new DefaultHolidayTranslator(),
            $app['config']->get('holidays.locale') ?: null,
        ));

        $this->app->singleton(HolidayRepository::class, fn (Application $app) => $this->makeRepository($app));

        $this->app->singleton(HolidayExporter::class, fn (Application $app) => new HolidayExporter(
            $app->make(HolidayCompiler::class),
            $app->make(Filesystem::class),
            $app->make(SundayWarningReporter::class),
            (string) $app['config']->get('holidays.export.path', storage_path('app/exports/holidays.csv')),
            (string) $app['config']->get('holidays.export.delimiter', ';'),
            $app->make(HolidayTranslator::class),
            $app['config']->get('holidays.export.locale') ?: null,
        ));

        $this->app->alias(HolidaysManager::class, 'thehouseofel.holidays');
    }

    public function boot(): void
    {
        $this->loadTranslationsFrom(KHOLIDAYS_PATH . '/lang', 'holidays');

        if ($this->app->runningInConsole()) {
            $this->commands([
                HolidaysCacheCommand::class,
                HolidaysClearCommand::class,
                HolidaysExportCommand::class,
                HolidaysCheckCommand::class,
            ]);

            // `php artisan optimize` / `optimize:clear` (Laravel >= 11.27)
            if (method_exists($this, 'optimizes')) {
                $this->optimizes(
                    optimize: 'holidays:cache',
                    clear: 'holidays:clear',
                    key: 'holidays',
                );
            }

            $this->publishesMigrations([
                KHOLIDAYS_PATH . '/database/migrations' => database_path('migrations'),
            ], 'holidays-migrations');

            $this->publishes([
                KHOLIDAYS_PATH . '/config/holidays.php' => config_path('holidays.php'),
            ], 'holidays-config');

            $this->publishes([
                KHOLIDAYS_PATH . '/lang' => $this->app->langPath('vendor/holidays'),
            ], 'holidays-lang');
        }
    }

    private function makeRepository(Application $app): HolidayRepository
    {
        $config = $app['config'];
        $driver = $config->get('holidays.driver', 'config');

        return match ($driver) {
            'config' => new DefinitionHolidayRepository(
                $app->make(DefinitionRegistry::class),
                $app->make(HolidayCalculator::class),
                $app->make(CompiledHolidays::class),
                $app->make(SundayWarningReporter::class),
            ),
            'database' => $config->get('holidays.cache.enabled', true)
                ? new CachedHolidayRepository(
                    $app->make(EloquentHolidayRepository::class),
                    $app['cache']->store($config->get('holidays.cache.store')),
                    (int) $config->get('holidays.cache.ttl', 21600),
                    (string) $config->get('holidays.cache.prefix', 'holidays'),
                )
                : $app->make(EloquentHolidayRepository::class),
            default => throw new InvalidArgumentException("Driver de festivos '$driver' no soportado. Usa 'config' o 'database'."),
        };
    }

    private static function packageDefinition(string $country): mixed
    {
        $path = KHOLIDAYS_PATH . '/definitions/' . strtolower(trim($country)) . '.php';

        if (! is_file($path)) {
            throw new InvalidHolidayDefinition("El paquete no incluye definiciones para el país '$country' (holidays.package_definitions).");
        }

        return require $path;
    }
}
