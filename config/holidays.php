<?php

return [
    'export_csv_path' => storage_path('app/exports/holidays.csv'),

    // Valores por defecto cuando se llama a Holidays::get() o Holidays::for(year: 2026)
    'defaults' => [
        'country' => 'es',
        'region'  => 'es-ct',
        'city'    => 'barcelona',
    ],

    // Países habilitados para exportar al DWH (debe existir config/holidays/{codigo}.php)
    'enabled_countries' => [
        'es',
        // 'de',
    ],
];
