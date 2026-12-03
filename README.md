# Laravel Holidays

Festivos nacionales, regionales y locales para Laravel, **definidos en código** y actualizables desde cada aplicación sin necesidad de hacer `composer update`.

- Festivos fijos, móviles (relativos a Pascua) y excepciones anuales (traslados).
- Jerarquía **país → región → ciudad** (p.ej. España → Cataluña → Barcelona).
- Dos orígenes de datos: directamente desde las definiciones (`config`) o desde una tabla de base de datos (`database`).
- Export a CSV para cargar los festivos en un DWH compartido por varias aplicaciones.
- Detección de festivos que caen en domingo sin una excepción que indique si se trasladan.
- Caché compilada integrada en `php artisan optimize`.

## Índice

- [Requisitos](#requisitos)
- [Instalación](#instalación)
- [Uso rápido](#uso-rápido)
- [Consultar festivos (`Holidays`)](#consultar-festivos-holidays)
- [Definir festivos (`Holiday`)](#definir-festivos-holiday)
  - [Estructura](#estructura)
  - [Festivos fijos, de Pascua y excepciones anuales](#festivos-fijos-de-pascua-y-excepciones-anuales)
  - [Sobrescribir o ampliar las definiciones del paquete](#sobrescribir-o-ampliar-las-definiciones-del-paquete)
  - [Añadir solo excepciones](#añadir-solo-excepciones)
  - [Reglas de combinación](#reglas-de-combinación)
- [Textos e idiomas](#textos-e-idiomas)
- [Festivos en domingo](#festivos-en-domingo)
- [Origen de los datos (drivers)](#origen-de-los-datos-drivers)
  - [Driver `config`](#driver-config)
  - [Driver `database`](#driver-database)
  - [Escenario: app central + DWH + varias apps](#escenario-app-central--dwh--varias-apps)
- [Comandos Artisan](#comandos-artisan)
- [Configuración](#configuración)
- [Arquitectura](#arquitectura)
- [Tests](#tests)

## Requisitos

- PHP 8.2+
- Laravel 11 o 12 (la integración con `php artisan optimize` requiere Laravel 11.27+)

## Instalación

```bash
composer require kalel1500/laravel-holidays
```

El ServiceProvider se registra automáticamente. Opcionalmente puedes publicar la configuración:

```bash
php artisan vendor:publish --tag=holidays-config
```

Si vas a usar el driver `database` publica y ejecuta la migración:

```bash
php artisan vendor:publish --tag=holidays-migrations
php artisan migrate
```

Para modificar los textos de los festivos o añadir idiomas (ver [Textos e idiomas](#textos-e-idiomas)):

```bash
php artisan vendor:publish --tag=holidays-lang
```

## Uso rápido

```php
use Thehouseofel\Holidays\Infrastructure\Facades\Holidays;

Holidays::get();                                  // ['2026-01-01', '2026-01-06', ...]
Holidays::for(city: 'bcn', year: 2026);           // Nacionales + Cataluña + Barcelona
Holidays::isHoliday('2026-09-24', city: 'bcn');   // true
```

El paquete incluye por defecto los festivos de **España** (nacionales), **Cataluña** (`es-ct`), **Comunidad de Madrid** (`es-md`) y **Barcelona** (`barcelona`). Puedes ampliarlos, sobrescribirlos o desactivarlos (ver [Configuración](#configuración)).

## Consultar festivos (`Holidays`)

```php
use Thehouseofel\Holidays\Infrastructure\Facades\Holidays;

Holidays::get();                                  // Año actual con los valores por defecto de la config
Holidays::for(year: 2025);                        // Año concreto con los valores por defecto
Holidays::for(country: 'es', year: 2024);         // Solo festivos nacionales de España
Holidays::for(region: 'es-ct', year: 2024);       // Nacionales + regionales (el país se deduce de 'es-ct')
Holidays::for(region: 'de-bw', year: 2024);       // País 'de' deducido del código ISO 3166-2
Holidays::for(city: 'bcn', year: 2025);           // Nacionales + región de la ciudad + locales
Holidays::for(years: [2024, 2025]);               // Varios años

Holidays::detailed(city: 'barcelona');            // Igual que for() pero devuelve objetos ResolvedHoliday
Holidays::isHoliday('2026-12-25');                // string 'Y-m-d' o DateTimeInterface/Carbon
Holidays::isHoliday(now(), region: 'es-md');

Holidays::clearCache();                           // Invalida la caché de festivos (solo la del paquete)
```

`for()` devuelve un array de fechas `Y-m-d` ordenadas y sin repetidos. `detailed()` devuelve objetos `ResolvedHoliday` con `country`, `region`, `city`, `date`, `year`, `code`, `name` (en el idioma actual), `moved` y `customName`.

Reglas para resolver la consulta:

| Parámetros indicados | Resultado |
|---|---|
| Ninguno (`get()`, `for(year: ...)`) | Se usan `defaults.country`, `defaults.region` y `defaults.city` de la config |
| `country` | Solo festivos nacionales de ese país |
| `region` (sin `country`) | El país se deduce del código ISO (`es-ct` → `es`); si no, el país por defecto |
| `city` (sin `region`) | La región se obtiene de la propia ciudad |
| `year` / `years` | Si no se indican, el año actual (según `app.timezone`) |

Los alias de ciudades (`bcn` → `barcelona`) se configuran en `city_aliases`.

## Definir festivos (`Holiday`)

La fachada `Holiday` permite definir los festivos con parámetros tipados (con autocompletado en el IDE) en lugar de arrays con claves. Normalmente se usa en el método `boot()` de un ServiceProvider de tu aplicación (p.ej. `AppServiceProvider`).

### Estructura

```php
use Thehouseofel\Holidays\Domain\Enums\HolidayDay;
use Thehouseofel\Holidays\Domain\Enums\HolidayEaster;
use Thehouseofel\Holidays\Infrastructure\Facades\Holiday;

Holiday::define(
    Holiday::country(
        country: 'es',
        national: Holiday::national(
            fixed: [
                Holiday::fixed(date: '01-01', code: HolidayDay::newYear),
                Holiday::fixed(date: '12-25', code: HolidayDay::christmasDay),
            ],
            easter_holidays: [
                Holiday::easter(name: HolidayEaster::goodFriday),
            ],
            yearly_exceptions: [
                Holiday::yearException(year: 2026, code: HolidayDay::allSaintsDay),
            ],
        ),
        regions: [
            Holiday::region(
                key: 'es-ct',
                fixed: [
                    Holiday::fixed(date: '06-24', code: HolidayDay::santJoan),
                ],
                easter_holidays: [
                    Holiday::easter(name: HolidayEaster::easterMonday),
                ],
            ),
        ],
        cities: [
            Holiday::city(
                key: 'barcelona',
                region: 'es-ct',
                fixed: [
                    Holiday::fixed(date: '09-24', code: HolidayDay::laMerce),
                ],
                easter_holidays: [
                    Holiday::easter(name: HolidayEaster::whitMonday),
                ],
            ),
        ],
    ),
);
```

Ningún parámetro de `national`, `region` o `city` es obligatorio: solo defines lo que quieras añadir o cambiar.

Puedes ver la definición completa que trae el paquete en [`definitions/es.php`](definitions/es.php).

### Festivos fijos, de Pascua y excepciones anuales

| Factoría | Descripción |
|---|---|
| `Holiday::fixed(date: 'MM-DD', code: ..., text: null)` | Festivo que se repite cada año el mismo día. |
| `Holiday::easter(name: HolidayEaster::..., text: null, code: null)` | Festivo relativo al Domingo de Pascua. Si no se indica `code` se usa el valor del enum (`good_friday`...). |
| `Holiday::yearException(year: ..., code: ..., newDate: null, text: null)` | Excepción para un año concreto. |

**El `code`** identifica el festivo de forma estable. Puede ser un caso de `HolidayDay`, cualquier `BackedEnum` propio o un string (`'sant_narcis'`). Gracias al `code` se puede sobrescribir, trasladar y comprobar si cae en domingo.

**Festivos de Pascua disponibles** (`HolidayEaster`): `carnivalMonday`, `carnivalTuesday`, `ashWednesday`, `palmSunday`, `maundyThursday`, `goodFriday`, `holySaturday`, `easterSunday`, `easterMonday`, `ascensionDay`, `whitSunday`, `whitMonday`, `corpusChristi`.

**Excepciones anuales** (`yearException`). `newDate` acepta `'YYYY-MM-DD'` o `'MM-DD'` y debe pertenecer al año indicado:

| Caso | Efecto |
|---|---|
| `code` definido en el mismo nivel + `newDate` | El festivo se **traslada** a esa fecha ese año. |
| `code` definido en el mismo nivel, sin `newDate` | Ese año **no se celebra / no se traslada**. Sirve para confirmar que un festivo en domingo no tiene sustituto. |
| `code` heredado de un nivel superior + `newDate` | Se añade en este nivel. P.ej. Madrid traslada al lunes el festivo nacional de Todos los Santos. |
| `code` nuevo + `newDate` | Festivo puntual solo para ese año. |

```php
Holiday::region(
    key: 'es-md',
    yearly_exceptions: [
        // Festivo nacional que cae en domingo y Madrid traslada al lunes
        Holiday::yearException(year: 2026, code: HolidayDay::allSaintsDay, newDate: '2026-11-02'), // → 'Todos los Santos (trasladado)'
    ],
);
```

### Sobrescribir o ampliar las definiciones del paquete

Las definiciones del paquete se cargan primero y después las de tu aplicación, que tienen prioridad. **No necesitas actualizar el paquete** para añadir los traslados de un año nuevo:

```php
Holiday::define(
    Holiday::country(
        country: 'es',
        national: Holiday::national(
            yearly_exceptions: [
                Holiday::yearException(year: 2030, code: HolidayDay::threeKingsDay, newDate: '2030-01-07'),
            ],
        ),
        regions: [
            Holiday::region(
                key: 'es-ct',
                yearly_exceptions: [
                    Holiday::yearException(year: 2029, code: HolidayDay::santJoan, newDate: '...'),
                ],
            ),
        ],
        cities: [
            // Nueva ciudad
            Holiday::city(
                key: 'girona',
                region: 'es-ct',
                fixed: [Holiday::fixed(date: '10-29', code: 'sant_narcis', text: 'Sant Narcís')], // code propio sin traducción → texto explícito
            ),
        ],
    ),
);
```

### Añadir solo excepciones

Si solo quieres añadir excepciones sin redefinir nada más:

```php
Holiday::define(
    Holiday::addYearException(for: 'country', name: 'es', year: 2030, code: HolidayDay::threeKingsDay, newDate: '2030-01-07'),
    Holiday::addYearException(for: 'region', name: 'es-ct', year: 2029, code: HolidayDay::santJoan, newDate: '...'),

    // Sin 'for'/'name': se busca automáticamente el nivel que define ese code (Barcelona)
    Holiday::addYearException(year: 2028, code: HolidayDay::laMerce, newDate: '...'),
);
```

- `for` acepta `'country'` (o `'national'`), `'region'`, `'city'` o el enum `HolidayScope`.
- Si el `code` está definido en varios niveles o países, se lanza una excepción pidiendo indicar `for`, `name` y/o `country`.
- Para trasladar en una región un festivo heredado (p.ej. nacional) indica siempre `for` y `name`.

### Reglas de combinación

- Los festivos (`fixed`, `easter_holidays`) se combinan por **`code`**: mismo `code` = se sustituye; `code` nuevo = se añade.
- Las excepciones se combinan por **año + `code`**.
- Un parámetro no indicado (`null`) no modifica lo que ya existe.
- Las regiones y ciudades se combinan por `key`; las que no menciones se mantienen.
- Con `replace: true` (en `country`, `national`, `region` o `city`) la definición sustituye por completo a la anterior en vez de combinarse:

```php
// Barcelona solo tendrá La Mercè (se descartan el resto de festivos locales del paquete)
Holiday::define(Holiday::country(country: 'es', cities: [
    Holiday::city(key: 'barcelona', region: 'es-ct', replace: true, fixed: [
        Holiday::fixed(date: '09-24', code: HolidayDay::laMerce),
    ]),
]));
```

> Las factorías (`Holiday::country()`, `Holiday::fixed()`...) no necesitan el container. En tests unitarios o código sin Laravel puedes usar el builder puro `Thehouseofel\Holidays\Domain\Definition\HolidayBuilder`, que tiene exactamente los mismos métodos.

## Textos e idiomas

El parámetro `text` es **opcional** (en el 99% de los casos se puede omitir): el texto de cada festivo se obtiene de las traducciones de Laravel a partir de su `code`:

```php
// lang/es/holidays.php (incluido en el paquete, también en 'en')
return [
    'moved' => ':name (trasladado)',
    'days'  => [
        'new_year' => 'Año Nuevo',
        'la_merce' => 'La Mercè',
        // ...
    ],
];
```

- El texto se resuelve **al leer** en el idioma actual de la app (`app()->getLocale()`), así que si cambias de idioma (por usuario, por request...) los nombres de `Holidays::detailed()` cambian también. Para fijar un idioma usa `holidays.locale` (`HOLIDAYS_LOCALE`).
- Las excepciones que trasladan un festivo (`yearException` con `newDate` sobre un `code` existente o heredado) añaden el sufijo automáticamente: `Todos los Santos` → `Todos los Santos (trasladado)` / `All Saints' Day (moved)`.
- Si se indica `text` se usa tal cual y no se traduce. En una `yearException`, el `text` indicado es el texto final (no se le añade el sufijo).
- Prioridad: `text` explícito → traducción del `code` en el idioma actual → idioma de fallback de Laravel → texto en inglés del enum (`HolidayDay::label()`, `HolidayEaster::label()`) → el propio `code` humanizado (`fiesta_mayor` → `Fiesta mayor`).

Para modificar textos, añadir idiomas o traducir tus propios `code` publica los ficheros de idioma:

```bash
php artisan vendor:publish --tag=holidays-lang
```

```php
// lang/vendor/holidays/ca/holidays.php
return [
    'moved' => ':name (traslladat)',
    'days'  => [
        'new_year'    => 'Cap d\'Any',
        'sant_narcis' => 'Sant Narcís', // code propio
    ],
];
```

Con el driver `database` la columna `name` guarda el texto en el idioma del export (`holidays.export.locale`), pero las columnas `moved` y `custom_name` permiten volver a traducirlo por `code` en cada app al leerlo. Solo se mantiene el `name` de la tabla cuando es un texto personalizado (`custom_name = 1`) o cuando la app no tiene traducción para ese `code`.

## Festivos en domingo

Los festivos **fijos** que caen en domingo se descartan automáticamente (no afectan a días laborables). Si además no existe ninguna `yearException` con su `code` para ese año **en el mismo nivel**, se genera un aviso para que se revise si la administración lo traslada:

```
El festivo 'La Mercè' (code: la_merce) de city 'barcelona' cae en domingo el 2028-09-24 y no tiene ninguna yearException definida para 2028.
```

Para resolverlo añade una excepción con el día trasladado o, si no se traslada, una excepción sin `newDate`:

```php
Holiday::addYearException(year: 2028, code: HolidayDay::laMerce, newDate: '2028-09-25'); // se traslada
Holiday::addYearException(year: 2028, code: HolidayDay::laMerce);                        // no se traslada
```

¿Cuándo se notifican los avisos?

| Momento | Cómo |
|---|---|
| `ExportHolidaysToDwhJob` / `holidays:export` | Log + evento (en cada ejecución, p.ej. el cron diario) |
| `holidays:cache` (y `optimize`) | Tabla en consola + log + evento |
| `holidays:check` | Tabla en consola y código de salida `1` si hay avisos (ideal para CI o el scheduler) |
| Driver `config`, al calcular un año actual o futuro | Log + evento, como máximo una vez al día por aviso (`warnings.report_on_read`) |

Los avisos se escriben como `warning` en el canal de log por defecto (o en `warnings.log_channel`) y disparan el evento `Thehouseofel\Holidays\Infrastructure\Events\SundayHolidaysDetected`, que puedes escuchar para enviar un email, un mensaje a Slack, etc.:

```php
use Illuminate\Support\Facades\Event;
use Thehouseofel\Holidays\Infrastructure\Events\SundayHolidaysDetected;

Event::listen(function (SundayHolidaysDetected $event) {
    foreach ($event->warnings as $warning) {
        // $warning->message(), $warning->code, $warning->date, $warning->scope, $warning->key...
    }
});
```

## Origen de los datos (drivers)

Se configura con `holidays.driver` (o la variable `HOLIDAYS_DRIVER`).

### Driver `config`

Valor por defecto. Los festivos se calculan a partir de las definiciones (`Holiday::define()`), sin base de datos. El cálculo es muy rápido y se memoriza durante la petición.

En producción puedes precompilarlos con:

```bash
php artisan holidays:cache
```

Se genera `bootstrap/cache/holidays.php` con los años configurados en `holidays.years` (por defecto el actual y el siguiente). Igual que `config:cache`, mientras exista el fichero los cambios en las definiciones **no se aplican** a esos años hasta volver a ejecutar `holidays:cache` o `holidays:clear`. Los años que no estén en el fichero se calculan al vuelo.

Ambos comandos están registrados en `php artisan optimize` y `php artisan optimize:clear`, así que si ya usas `optimize` en tus despliegues no tienes que hacer nada más.

### Driver `database`

Los festivos se leen de la tabla `holidays` (configurable en `holidays.database`):

| Columna | Ejemplo |
|---|---|
| `country` | `es` |
| `region` | `all`, `es-ct` |
| `city` | `all`, `barcelona` |
| `date` | `2026-09-24` |
| `year` | `2026` |
| `code` | `la_merce` (nullable) |
| `name` | `La Mercè` |
| `moved` | `0` / `1` — trasladado por una `yearException` |
| `custom_name` | `0` / `1` — `1` si `name` es un texto personalizado (no se traduce) |

Las consultas se cachean (`Cache::remember`) por país y año durante `holidays.cache.ttl` segundos. Tras actualizar la tabla puedes invalidar la caché con `Holidays::clearCache()` o `php artisan holidays:clear` (solo afecta a las claves del paquete, no al resto de la caché de la app).

### Escenario: app central + DWH + varias apps

Pensado para organizaciones con muchas aplicaciones que no quieren actualizar el paquete en todas ellas cada año:

1. **App central** (driver `config`): mantiene las definiciones actualizadas y programa el export diario:

    ```php
    // routes/console.php
    use Illuminate\Support\Facades\Schedule;
    use Thehouseofel\Holidays\Infrastructure\Jobs\ExportHolidaysToDwhJob;

    Schedule::job(new ExportHolidaysToDwhJob())->daily();
    ```

    El CSV (`holidays.export.path`, separado por `;`) tiene las mismas columnas que la tabla: `country;region;city;date;year;code;name;moved;custom_name`. La columna `name` va en el idioma de `holidays.export.locale` (por defecto, el de la app).

2. **DWH**: carga el CSV en su tabla de festivos.

3. **Resto de apps** (driver `database`): copian la tabla del DWH a su base de datos local (con su proceso habitual de sincronización) y consultan con `Holidays::for(...)`. Después de la sincronización conviene llamar a `Holidays::clearCache()`.

El CSV y la caché de `holidays:cache` salen exactamente de la misma compilación (`HolidayCompiler`); solo cambia el formato de salida.

## Comandos Artisan

| Comando | Descripción |
|---|---|
| `php artisan holidays:cache [--year=2026 --year=2027]` | Compila las definiciones en `bootstrap/cache/holidays.php`. Incluido en `optimize`. |
| `php artisan holidays:clear` | Elimina el fichero compilado e invalida la caché de consultas. Incluido en `optimize:clear`. |
| `php artisan holidays:export [--path=...] [--year=...]` | Genera el CSV para el DWH (lo mismo que `ExportHolidaysToDwhJob`). |
| `php artisan holidays:check [--year=...] [--country=...]` | Lista los festivos en domingo sin `yearException`. Devuelve error si hay alguno. |

## Configuración

`config/holidays.php`:

| Clave | Por defecto | Descripción |
|---|---|---|
| `driver` | `config` (`HOLIDAYS_DRIVER`) | `config` o `database`. |
| `defaults.country` | `es` (`HOLIDAYS_COUNTRY`) | País por defecto. |
| `defaults.region` | `null` (`HOLIDAYS_REGION`) | Región por defecto (p.ej. `es-ct`). |
| `defaults.city` | `null` (`HOLIDAYS_CITY`) | Ciudad por defecto (p.ej. `barcelona`). |
| `city_aliases` | `['bcn' => 'barcelona', 'mad' => 'madrid']` | Alias para consultar ciudades. |
| `package_definitions` | `['es']` | Definiciones del paquete que se cargan. `[]` para no cargar ninguna. |
| `locale` | `null` (`HOLIDAYS_LOCALE`) | Idioma de los textos (`null` = idioma actual de la app). |
| `years.before` / `years.after` | `0` / `1` | Años alrededor del actual que se compilan/exportan. |
| `countries` | `null` | Países que se compilan/exportan (`null` = todos los definidos). |
| `compiled_path` | `null` | Ruta del fichero de `holidays:cache` (`null` = `bootstrap/cache/holidays.php`). |
| `database.connection` / `database.table` | `null` / `holidays` | Conexión y tabla del driver `database`. |
| `cache.enabled` / `store` / `ttl` / `prefix` | `true` / `null` / `21600` / `holidays` | Caché de consultas del driver `database`. |
| `export.path` / `export.delimiter` / `export.locale` | `storage/app/exports/holidays.csv` / `;` / `null` | CSV del export e idioma de la columna `name`. |
| `warnings.enabled` | `true` | Activa los avisos de festivos en domingo. |
| `warnings.report_on_read` | `true` | Notificar también al calcular un año con el driver `config`. |
| `warnings.log_channel` | `null` (`HOLIDAYS_LOG_CHANNEL`) | Canal de log de los avisos. |

## Arquitectura

```
src/
├── Domain/                      # PHP puro, sin Laravel (testeable con tests unitarios)
│   ├── Contracts/               # HolidayRepository, HolidayTranslator, Clock
│   ├── Definition/              # Objetos de definición, HolidayBuilder y DefinitionRegistry (combinación)
│   ├── Enums/                   # HolidayDay, HolidayEaster, HolidayScope
│   ├── Objects/                 # ResolvedHoliday, SundayHolidayWarning, HolidayCompilation, HolidayQuery
│   ├── Services/                # HolidayCalculator, HolidayCompiler, HolidayFinder
│   ├── Support/                 # Dates (Pascua, validaciones), DefaultHolidayTranslator, SystemClock, FixedClock
│   └── HolidaySettings.php      # Configuración del dominio como value object
└── Infrastructure/              # Laravel: fachadas, repositorios, caché, comandos, job, eventos
```

El dominio nunca llama a `config()`: recibe un `HolidaySettings` con valores por defecto razonables. En tests unitarios basta con `new HolidaySettings()` (o sobrescribir solo lo necesario con named arguments: `new HolidaySettings(defaultCity: 'barcelona')`), y en Laravel el ServiceProvider lo construye con `HolidaySettings::fromArray(config('holidays'))`.

Con los textos ocurre lo mismo: el dominio nunca llama a `__()`. Depende del contrato `HolidayTranslator`, cuya implementación por defecto (`DefaultHolidayTranslator`) usa el texto en inglés de los enums y se puede sobrescribir sin container (`new DefaultHolidayTranslator(['new_year' => 'Año Nuevo'], ':name (trasladado)')`). En Laravel se usa `LaravelHolidayTranslator`, que lee los ficheros `lang` y recurre a la implementación por defecto si no encuentra la traducción.

Ejemplo de uso del dominio sin Laravel:

```php
use Thehouseofel\Holidays\Domain\Definition\DefinitionRegistry;
use Thehouseofel\Holidays\Domain\Definition\HolidayBuilder as Holiday;
use Thehouseofel\Holidays\Domain\HolidaySettings;
use Thehouseofel\Holidays\Domain\Services\HolidayCalculator;
use Thehouseofel\Holidays\Domain\Services\HolidayCompiler;
use Thehouseofel\Holidays\Domain\Support\FixedClock;

$registry = (new DefinitionRegistry())->define(
    Holiday::country('es', national: Holiday::national(fixed: [Holiday::fixed('01-01', 'new_year')])),
);

$compilation = (new HolidayCompiler($registry, new HolidayCalculator(), new HolidaySettings(), new FixedClock('2026-06-01')))->compile();
$compilation->holidays; // ResolvedHoliday[]
$compilation->warnings; // SundayHolidayWarning[]
```

## Tests

```bash
composer test
```

## Licencia

[MPL-2.0](LICENSE)
