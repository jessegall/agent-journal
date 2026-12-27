<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Dto;

use Domain\Plugins\Dto\CheckerDescription;
use Domain\Plugins\Exceptions\PluginRefused;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CheckerDescription::class)]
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

    public function test_a_plugin_names_the_command_that_finds_the_folders_of_a_project(): void
    {
        $words = ['detect-folders', '--json'];
        $named = CheckerDescription::declared([...self::CHECKER, 'detect' => $words], []);

        $this->assertSame($words, $named->folderSearch->get());
        $this->assertTrue(CheckerDescription::declared(self::CHECKER, [])->folderSearch->isEmpty());
    }

    public function test_a_plugin_names_the_button_that_looks_anew_and_the_command_behind_it(): void
    {
        $words = ['detect-folders', '--fresh'];

        $named = CheckerDescription::declared(
            [...self::CHECKER, 'detect_again' => $words, 'detect_label' => 'Auto detect'],
            [],
        );

        $this->assertSame($words, $named->newFolderSearch->get());
        $this->assertSame('Auto detect', $named->folderSearchLabel->get());
    }

    #[TestWith(['detect_again', ['detect', '; rm']])]
    #[TestWith(['detect_label', ' Auto detect'])]
    public function test_a_button_that_looks_anew_with_wrong_words_is_refused(string $key, mixed $value): void
    {
        $this->expectException(PluginRefused::class);

        CheckerDescription::declared([...self::CHECKER, $key => $value], []);
    }

    #[TestWith(['detect-folders'])]
    #[TestWith([['detect folders']])]
    #[TestWith([['detect', '; rm']])]
    #[TestWith([['words' => 'detect']])]
    public function test_a_command_that_is_no_list_of_plain_words_is_refused(mixed $words): void
    {
        $this->expectException(PluginRefused::class);

        CheckerDescription::declared([...self::CHECKER, 'detect' => $words], []);
    }
}
