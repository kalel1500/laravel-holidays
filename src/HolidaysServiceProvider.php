<?php

declare(strict_types=1);

namespace Thehouseofel\Holidays;

use Illuminate\Support\ServiceProvider;
use Thehouseofel\Holidays\Domain\Contracts\HolidayRepository;
use Thehouseofel\Holidays\Infrastructure\Repositories\Eloquent\EloquentHolidayRepository;
use Thehouseofel\Holidays\Infrastructure\Support\HolidaysManager;

class HolidaysServiceProvider extends ServiceProvider
{
    /**
     * All of the container singletons that should be registered.
     */
    public array $singletons = [
        'thehouseofel.holidays'  => HolidaysManager::class,
        HolidayRepository::class => EloquentHolidayRepository::class,
    ];

    /**
     * Register any application services.
     *
     * @return void
     */
    public function register(): void
    {
        if (! defined('KHOLIDAYS_PATH')) {
            define('KHOLIDAYS_PATH', realpath(__DIR__ . '/../'));
        }

        // Configuración - Mergear la configuración del paquete con la configuración de la aplicación, solo hará falta publicar si queremos sobreescribir alguna configuración
        $this->mergeConfigFrom(KHOLIDAYS_PATH . '/config/holidays_spain.php', 'holidays_spain');
    }

    /**
     * Bootstrap the application services.
     *
     * @return void
     */
    public function boot(): void
    {
        if ($this->app->runningInConsole()) {

            // Migraciones
            $this->publishesMigrations([
                KHOLIDAYS_PATH . '/database/migrations' => database_path('migrations'),
            ], 'holidays-migrations');

            // Config
            $this->publishes([
                KHOLIDAYS_PATH . '/config/holidays.php' => config_path('holidays.php'),
            ], 'holidays-config');
        }
    }
}
