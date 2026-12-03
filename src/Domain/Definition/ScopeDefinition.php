<?php

declare(strict_types=1);

namespace Thehouseofel\Holidays\Domain\Definition;

use Thehouseofel\Holidays\Domain\Exceptions\InvalidHolidayDefinition;

/**
 * Base común para los tres niveles (nacional, región y ciudad).
 *
 * Las listas son null cuando "no se han definido", lo que permite distinguir entre
 * "no tocar lo que ya hay" (null) y "dejarlo vacío" ([]) al combinar definiciones.
 */
abstract class ScopeDefinition
{
    /** @var array<string, FixedHoliday>|null */
    public readonly ?array $fixed;

    /** @var array<string, EasterHoliday>|null */
    public readonly ?array $easterHolidays;

    /** @var array<string, YearException>|null */
    public readonly ?array $yearlyExceptions;

    /**
     * @param FixedHoliday[]|null  $fixed
     * @param EasterHoliday[]|null $easterHolidays
     * @param YearException[]|null $yearlyExceptions
     */
    public function __construct(
        ?array $fixed = null,
        ?array $easterHolidays = null,
        ?array $yearlyExceptions = null,
        public readonly bool $replace = false,
    ) {
        $this->fixed = self::keyed($fixed, FixedHoliday::class, fn (FixedHoliday $h) => $h->code);
        $this->easterHolidays = self::keyed($easterHolidays, EasterHoliday::class, fn (EasterHoliday $h) => $h->code);
        $this->yearlyExceptions = self::keyed($yearlyExceptions, YearException::class, fn (YearException $e) => $e->key());
    }

    /** @return FixedHoliday[] */
    public function fixedHolidays(): array
    {
        return array_values($this->fixed ?? []);
    }

    /** @return EasterHoliday[] */
    public function easter(): array
    {
        return array_values($this->easterHolidays ?? []);
    }

    /** @return YearException[] */
    public function exceptions(): array
    {
        return array_values($this->yearlyExceptions ?? []);
    }

    /** @return array<string, YearException> */
    public function exceptionsFor(int $year): array
    {
        $result = [];
        foreach ($this->exceptions() as $exception) {
            if ($exception->year === $year) {
                $result[$exception->code] = $exception;
            }
        }

        return $result;
    }

    public function definesCode(string $code): bool
    {
        return isset($this->fixed[$code]) || isset($this->easterHolidays[$code]);
    }

    /**
     * @return array<string, array{text: ?string, fallback: ?string}> code => texto propio y code alternativo
     *                                                                  para traducir (enum de Pascua)
     */
    public function texts(): array
    {
        $texts = [];
        foreach ($this->fixedHolidays() as $holiday) {
            $texts[$holiday->code] = ['text' => $holiday->text, 'fallback' => null];
        }
        foreach ($this->easter() as $holiday) {
            $texts[$holiday->code] = ['text' => $holiday->text, 'fallback' => $holiday->name->value];
        }

        return $texts;
    }

    /**
     * Combina las listas de este nivel con las de $other (que tiene prioridad).
     * Los elementos se sustituyen por "code" (o "año:code" en las excepciones).
     *
     * @return array{0: ?array, 1: ?array, 2: ?array}
     */
    protected function mergedLists(self $other): array
    {
        if ($other->replace) {
            return [$other->fixed, $other->easterHolidays, $other->yearlyExceptions];
        }

        return [
            self::mergeList($this->fixed, $other->fixed),
            self::mergeList($this->easterHolidays, $other->easterHolidays),
            self::mergeList($this->yearlyExceptions, $other->yearlyExceptions),
        ];
    }

    /**
     * @return YearException[]
     */
    protected function exceptionsWith(YearException $exception): array
    {
        $exceptions = $this->yearlyExceptions ?? [];
        $exceptions[$exception->key()] = $exception;

        return array_values($exceptions);
    }

    private static function mergeList(?array $base, ?array $override): ?array
    {
        if ($override === null) {
            return $base;
        }

        return array_replace($base ?? [], $override);
    }

    private static function keyed(?array $items, string $class, callable $key): ?array
    {
        if ($items === null) {
            return null;
        }

        $result = [];
        foreach ($items as $item) {
            if (!$item instanceof $class) {
                $type = get_debug_type($item);
                throw new InvalidHolidayDefinition("Se esperaba una instancia de $class y se ha recibido $type.");
            }
            $result[$key($item)] = $item;
        }

        return $result;
    }
}
