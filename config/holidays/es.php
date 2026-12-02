<?php

return [
    // =========================================================================
    // NIVEL 1: NACIONAL (Aplica a toda España)
    // =========================================================================
    'fixed' => [
        '01-01' => 'Año Nuevo',
        '01-06' => 'Epifanía del Señor (Reyes)',
        '05-01' => 'Fiesta del Trabajo',
        '08-15' => 'Asunción de la Virgen',
        '10-12' => 'Fiesta Nacional de España',
        '11-01' => 'Todos los Santos',
        '12-06' => 'Día de la Constitución Española',
        '12-08' => 'Inmaculada Concepción',
        '12-25' => 'Natividad del Señor (Navidad)',
    ],

    'easter_holidays' => [
        'good_friday' => 'Viernes Santo',
    ],

    'yearly_exceptions' => [
        2026 => [],
        2027 => [],
        2028 => [],
        2029 => [],
        2030 => [
            // TODO - En 2030 caen dos festivos estatales en domingo (06-01 Reyes y 08-12 Inmaculada).
            // Revisar en el BOE/DOGC si se traslada alguno al lunes siguiente (2030-01-07 o 2030-12-09) o si uno queda como recuperable:
            // '2030-01-07' => 'Epifanía del Señor (trasladado)',
            // '2030-12-09' => 'Inmaculada Concepción (trasladado)',
        ],
    ],

    // =========================================================================
    // NIVEL 2: COMUNIDADES AUTÓNOMAS (Heredan el Nivel 1)
    // =========================================================================
    'regions' => [
        'es-ct' => [ // Cataluña
            'fixed' => [
                '06-24' => 'San Juan (Sant Joan)',
                '09-11' => 'Diada Nacional de Cataluña',
                '12-26' => 'San Esteban (Sant Esteve)',
            ],
            'easter_holidays' => [
                'easter_monday' => 'Lunes de Pascua',
            ],
            'yearly_exceptions' => [
                2026 => [],
                2027 => [],
                2028 => [],
                2029 => [
                    // TODO - En 2029 el 24-06 (San Juan) cae en domingo.
                    // Revisar en el DOGC si la Generalitat lo compensa con Lunes de Pascua / Sant Esteve (ya incluidos) o decreta otro día sustituto.
                ],
                2030 => [],
            ],
        ],

        'es-md' => [ // Comunidad de Madrid
            'fixed' => [
                '05-02' => 'Fiesta de la Comunidad de Madrid',
            ],
            'easter_holidays' => [
                'maundy_thursday' => 'Jueves Santo',
            ],
            'yearly_exceptions' => [
                2026 => [
                    '2026-11-02' => 'Todos los Santos (trasladado)',
                    '2026-12-07' => 'Día de la Constitución (trasladado)',
                ],
                2027 => [],
            ],
        ],
    ],

    // =========================================================================
    // NIVEL 3: CIUDADES (Heredan su región + Nivel 1)
    // =========================================================================
    'cities' => [
        'barcelona' => [
            'region' => 'es-ct',
            'fixed' => [
                '09-24' => 'La Mercè',
            ],
            'easter_holidays' => [
                'whit_monday' => 'Segunda Pascua (Pascua Granada)',
            ],
            'yearly_exceptions' => [
                2026 => [],
                2027 => [],
                2028 => [
                    // TODO - En 2028 el 24-09 (La Mercè) cae en domingo.
                    // Cuando el Ajuntament de Barcelona publique el sustituto oficial, añadirlo aquí:
                    // '2028-06-05' => 'Festivo local sustituto La Mercè',
                ],
                2029 => [],
                2030 => [],
            ],
        ],
    ],
];
