<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Dto;

use Domain\Plugins\Dto\CheckerDescription;
use Domain\Plugins\Exceptions\PluginRefused;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(CheckerDescription::class)]
final class CheckerDescriptionTest extends EngineTestCase
{
    private const array CHECKER = [
        'key' => 'words',
        'files' => ['**/*.vue', '**/*.cs'],
    ];

    public function test_a_plugin_names_the_button_of_its_check(): void
    {
        $named = CheckerDescription::declared([...self::CHECKER, 'label' => 'Scan for sins'], []);

        $this->assertSame('Scan for sins', $named->label->get());
        $this->assertTrue(CheckerDescription::declared(self::CHECKER, [])->label->isEmpty());
    }

    #[TestWith([' Scan'])]
    #[TestWith(["Scan\nfor sins"])]
    #[TestWith(['Scan the whole project for every sin there is'])]
    #[TestWith([['Scan']])]
    public function test_words_that_do_not_fit_a_button_are_refused(mixed $label): void
    {
        $this->expectException(PluginRefused::class);

        CheckerDescription::declared([...self::CHECKER, 'label' => $label], []);
    }
}
