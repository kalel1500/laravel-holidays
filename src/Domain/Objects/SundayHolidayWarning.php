<?php

declare(strict_types=1);

namespace Thehouseofel\Holidays\Domain\Objects;

use Thehouseofel\Holidays\Domain\Enums\HolidayScope;

/**
 * Aviso: un festivo fijo cae en domingo y no existe ninguna yearException
 * (con su mismo code, año y nivel) que indique si se traslada o no.
 */
final class SundayHolidayWarning
{
    public function __construct(
        public readonly string $country,
        public readonly HolidayScope $scope,
        public readonly string $key,
        public readonly string $code,
        public readonly string $date,
        public readonly int $year,
        public readonly string $text,
    ) {
    }

    public function id(): string
    {
        return implode(':', [$this->country, $this->scope->value, $this->key, $this->code, $this->year]);
    }

    public function message(): string
    {
        return sprintf(
            "El festivo '%s' (code: %s) de %s '%s' cae en domingo el %s y no tiene ninguna yearException definida para %d. "
            . "Añade Holiday::yearException(year: %d, code: '%s', newDate: '...') con el día trasladado, o sin newDate si no se traslada.",
            $this->text,
            $this->code,
            $this->scope->value,
            $this->key,
            $this->date,
            $this->year,
            $this->year,
            $this->code,
        );
    }

    public function toArray(): array
    {
        return [
            'country' => $this->country,
            'scope'   => $this->scope->value,
            'key'     => $this->key,
            'code'    => $this->code,
            'date'    => $this->date,
            'year'    => $this->year,
            'text'    => $this->text,
        ];
    }

    public static function fromArray(array $data): self
    {
        return new self(
            (string) $data['country'],
            HolidayScope::from((string) $data['scope']),
            (string) $data['key'],
            (string) $data['code'],
            (string) $data['date'],
            (int) $data['year'],
            (string) $data['text'],
        );
    }
}
