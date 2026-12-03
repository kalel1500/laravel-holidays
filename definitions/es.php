<?php

/*
|--------------------------------------------------------------------------
| Festivos de España incluidos en el paquete
|--------------------------------------------------------------------------
|
| Se cargan como definiciones "por defecto". Cualquier app puede sobrescribirlas
| o completarlas desde su propio ServiceProvider con Holiday::define(...) sin
| necesidad de actualizar el paquete.
|
| Cada festivo tiene un "code" estable que permite:
|   - Sobrescribirlo desde la app (mismo code = mismo festivo).
|   - Trasladarlo un año concreto con Holiday::yearException(...).
|   - Detectar si cae en domingo sin una yearException que lo resuelva.
|
*/

use Thehouseofel\Holidays\Domain\Definition\HolidayBuilder as Holiday;
use Thehouseofel\Holidays\Domain\Enums\HolidayDay;
use Thehouseofel\Holidays\Domain\Enums\HolidayEaster;

return Holiday::country(
    country: 'es',

    // =========================================================================
    // NIVEL 1: NACIONAL (aplica a toda España)
    // =========================================================================
    national: Holiday::national(
        fixed: [
            Holiday::fixed(date: '01-01', code: HolidayDay::newYear, text: 'Año Nuevo'),
            Holiday::fixed(date: '01-06', code: HolidayDay::threeKingsDay, text: 'Epifanía del Señor (Reyes)'),
            Holiday::fixed(date: '05-01', code: HolidayDay::labourDay, text: 'Fiesta del Trabajo'),
            Holiday::fixed(date: '08-15', code: HolidayDay::assumptionDay, text: 'Asunción de la Virgen'),
            Holiday::fixed(date: '10-12', code: HolidayDay::nationalDayOfSpain, text: 'Fiesta Nacional de España'),
            Holiday::fixed(date: '11-01', code: HolidayDay::allSaintsDay, text: 'Todos los Santos'),
            Holiday::fixed(date: '12-06', code: HolidayDay::constitutionDay, text: 'Día de la Constitución Española'),
            Holiday::fixed(date: '12-08', code: HolidayDay::immaculateConception, text: 'Inmaculada Concepción'),
            Holiday::fixed(date: '12-25', code: HolidayDay::christmasDay, text: 'Natividad del Señor (Navidad)'),
        ],
        easter_holidays: [
            Holiday::easter(name: HolidayEaster::goodFriday, text: 'Viernes Santo'),
        ],
        yearly_exceptions: [
            // 2026: Todos los Santos (11-01) y la Constitución (12-06) caen en domingo.
            // A nivel estatal no se trasladan: cada comunidad decide (ver 'es-md').
            Holiday::yearException(year: 2026, code: HolidayDay::allSaintsDay),
            Holiday::yearException(year: 2026, code: HolidayDay::constitutionDay),

            // TODO - En 2027 la Asunción (08-15) cae en domingo. Revisar en el BOE si se traslada.

            // TODO - En 2030 caen dos festivos estatales en domingo (01-06 Reyes y 12-08 Inmaculada).
            // Revisar en el BOE si se traslada alguno al lunes siguiente (2030-01-07 o 2030-12-09) o si no se trasladan:
            // Holiday::yearException(year: 2030, code: HolidayDay::threeKingsDay, newDate: '2030-01-07', text: 'Epifanía del Señor (trasladado)'),
            // Holiday::yearException(year: 2030, code: HolidayDay::immaculateConception, newDate: '2030-12-09', text: 'Inmaculada Concepción (trasladado)'),
        ],
    ),

    // =========================================================================
    // NIVEL 2: COMUNIDADES AUTÓNOMAS (heredan el nivel nacional)
    // =========================================================================
    regions: [
        // Cataluña
        Holiday::region(
            key: 'es-ct',
            fixed: [
                Holiday::fixed(date: '06-24', code: HolidayDay::santJoan, text: 'San Juan (Sant Joan)'),
                Holiday::fixed(date: '09-11', code: HolidayDay::nationalDayOfCatalonia, text: 'Diada Nacional de Cataluña'),
                Holiday::fixed(date: '12-26', code: HolidayDay::stStephenDay, text: 'San Esteban (Sant Esteve)'),
            ],
            easter_holidays: [
                Holiday::easter(name: HolidayEaster::easterMonday, text: 'Lunes de Pascua'),
            ],
            yearly_exceptions: [
                // TODO - En 2027 el 12-26 (Sant Esteve) cae en domingo. Revisar en el DOGC el sustituto.
                // TODO - En 2029 el 06-24 (San Juan) cae en domingo.
                // Revisar en el DOGC si la Generalitat decreta otro día sustituto.
            ],
        ),

        // Comunidad de Madrid
        Holiday::region(
            key: 'es-md',
            fixed: [
                Holiday::fixed(date: '05-02', code: HolidayDay::communityOfMadridDay, text: 'Fiesta de la Comunidad de Madrid'),
            ],
            easter_holidays: [
                Holiday::easter(name: HolidayEaster::maundyThursday, text: 'Jueves Santo'),
            ],
            yearly_exceptions: [
                Holiday::yearException(year: 2026, code: HolidayDay::allSaintsDay, newDate: '2026-11-02', text: 'Todos los Santos (trasladado)'),
                Holiday::yearException(year: 2026, code: HolidayDay::constitutionDay, newDate: '2026-12-07', text: 'Día de la Constitución (trasladado)'),
                // TODO - En 2027 el 05-02 (Fiesta de la Comunidad de Madrid) cae en domingo. Revisar en el BOCM.
            ],
        ),
    ],

    // =========================================================================
    // NIVEL 3: CIUDADES (heredan su región + nivel nacional)
    // =========================================================================
    cities: [
        Holiday::city(
            key: 'barcelona',
            region: 'es-ct',
            fixed: [
                Holiday::fixed(date: '09-24', code: HolidayDay::laMerce, text: 'La Mercè'),
            ],
            easter_holidays: [
                Holiday::easter(name: HolidayEaster::whitMonday, text: 'Segunda Pascua (Pascua Granada)'),
            ],
            yearly_exceptions: [
                // TODO - En 2028 el 09-24 (La Mercè) cae en domingo.
                // Cuando el Ajuntament de Barcelona publique el sustituto oficial, añadirlo aquí:
                // Holiday::yearException(year: 2028, code: HolidayDay::laMerce, newDate: '2028-09-25', text: 'La Mercè (trasladado)'),
            ],
        ),
    ],
);
