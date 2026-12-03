<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Origen de los festivos
    |--------------------------------------------------------------------------
    |
    | - 'config':   se calculan a partir de las definiciones (Holiday::define(...)).
    |               Usa `php artisan holidays:cache` (o `optimize`) para precompilarlos.
    | - 'database': se leen de la tabla de festivos (p.ej. cargada desde un DWH a partir
    |               del CSV que genera ExportHolidaysToDwhJob en una app central).
    |
    */
    'driver' => env('HOLIDAYS_DRIVER', 'config'),

    /*
    |--------------------------------------------------------------------------
    | Valores por defecto
    |--------------------------------------------------------------------------
    |
    | Se aplican cuando no se indica país, región ni ciudad: Holidays::get(),
    | Holidays::for(year: 2026), Holidays::isHoliday('2026-01-01')...
    |
    */
    'defaults' => [
        'country' => env('HOLIDAYS_COUNTRY', 'es'),
        'region'  => env('HOLIDAYS_REGION'),    // p.ej. 'es-ct'
        'city'    => env('HOLIDAYS_CITY'),      // p.ej. 'barcelona'
    ],

    // Alias para consultar ciudades de forma abreviada: Holidays::for(city: 'bcn')
    'city_aliases' => [
        'bcn' => 'barcelona',
        'mad' => 'madrid',
    ],

    /*
    |--------------------------------------------------------------------------
    | Definiciones incluidas en el paquete
    |--------------------------------------------------------------------------
    |
    | Países cuyas definiciones por defecto (carpeta `definitions` del paquete) se cargan.
    | Pon [] para no cargar ninguna y definirlo todo desde tu ServiceProvider.
    |
    */
    'package_definitions' => ['es'],

    /*
    |--------------------------------------------------------------------------
    | Idioma de los textos
    |--------------------------------------------------------------------------
    |
    | Los textos de los festivos se traducen por su "code" con los ficheros
    | lang del paquete (en, es). Publícalos con `--tag=holidays-lang` para
    | modificarlos o añadir idiomas/codes propios.
    |
    | null = idioma actual de la app (app()->getLocale()).
    |
    */
    'locale' => env('HOLIDAYS_LOCALE'),

    /*
    |--------------------------------------------------------------------------
    | Compilación (export CSV y holidays:cache)
    |--------------------------------------------------------------------------
    |
    | 'years':     años alrededor del actual que se compilan (por defecto, actual y siguiente).
    | 'countries': países a compilar. null = todos los definidos.
    |
    */
    'years' => [
        'before' => 0,
        'after'  => 1,
    ],

    'countries' => null,

    // Fichero generado por `php artisan holidays:cache` (null = bootstrap/cache/holidays.php)
    'compiled_path' => null,

    /*
    |--------------------------------------------------------------------------
    | Base de datos (driver 'database')
    |--------------------------------------------------------------------------
    */
    'database' => [
        'connection' => env('HOLIDAYS_DB_CONNECTION'),
        'table'      => env('HOLIDAYS_TABLE', 'holidays'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Caché de consultas (driver 'database')
    |--------------------------------------------------------------------------
    |
    | Evita ir a la base de datos en cada consulta. Holidays::clearCache() o
    | `php artisan holidays:clear` la invalidan sin tocar el resto de la caché.
    |
    */
    'cache' => [
        'enabled' => env('HOLIDAYS_CACHE', true),
        'store'   => env('HOLIDAYS_CACHE_STORE'),
        'ttl'     => 60 * 60 * 6, // segundos
        'prefix'  => 'holidays',
    ],

    /*
    |--------------------------------------------------------------------------
    | Export al DWH (ExportHolidaysToDwhJob / holidays:export)
    |--------------------------------------------------------------------------
    */
    'export' => [
        'path'      => storage_path('app/exports/holidays.csv'),
        'delimiter' => ';',
        'locale'    => env('HOLIDAYS_EXPORT_LOCALE'), // Idioma de la columna 'name' (null = idioma de la app)
    ],

    /*
    |--------------------------------------------------------------------------
    | Avisos de festivos en domingo sin yearException
    |--------------------------------------------------------------------------
    |
    | Siempre se notifican (log + evento SundayHolidaysDetected) al exportar y al
    | ejecutar holidays:cache. Con 'report_on_read' también se notifican (como máximo
    | una vez al día) cuando el driver 'config' calcula un año actual o futuro.
    |
    */
    'warnings' => [
        'enabled'        => true,
        'report_on_read' => true,
        'log_channel'    => env('HOLIDAYS_LOG_CHANNEL'),
    ],
];
