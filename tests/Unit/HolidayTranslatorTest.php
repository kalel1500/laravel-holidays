<?php

declare(strict_types=1);

namespace Thehouseofel\Holidays\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Thehouseofel\Holidays\Domain\Enums\HolidayDay;
use Thehouseofel\Holidays\Domain\Enums\HolidayEaster;
use Thehouseofel\Holidays\Domain\Support\DefaultHolidayTranslator;

class HolidayTranslatorTest extends TestCase
{
    public function test_default_translator_uses_enum_labels(): void
    {
        $translator = new DefaultHolidayTranslator();

        $this->assertSame("New Year's Day", $translator->text('new_year'));
        $this->assertSame('Good Friday', $translator->text('good_friday'));
        $this->assertNull($translator->text('unknown_code'));
        $this->assertSame('Epiphany (moved)', $translator->moved('Epiphany'));
    }

    public function test_default_translator_can_be_overridden_without_container(): void
    {
        $translator = new DefaultHolidayTranslator(['new_year' => 'Año Nuevo', 'own' => 'Propio'], ':name (trasladado)');

        $this->assertSame('Año Nuevo', $translator->text('new_year'));
        $this->assertSame('Propio', $translator->text('own'));
        $this->assertSame('Good Friday', $translator->text('good_friday'));
        $this->assertSame('Año Nuevo (trasladado)', $translator->moved('Año Nuevo'));
    }

    public static function locales(): array
    {
        return [['en'], ['es']];
    }

    #[DataProvider('locales')]
    public function test_lang_files_cover_every_enum_case(string $locale): void
    {
        $lines = require dirname(__DIR__, 2) . "/lang/$locale/holidays.php";

        $this->assertStringContainsString(':name', $lines['moved']);

        foreach ([...HolidayDay::cases(), ...HolidayEaster::cases()] as $case) {
            $this->assertNotSame('', $case->label());
            $this->assertArrayHasKey($case->value, $lines['days'], "Falta la traducción '$locale' de '$case->value'.");
        }

        $this->assertCount(count(HolidayDay::cases()) + count(HolidayEaster::cases()), $lines['days']);
    }
}
