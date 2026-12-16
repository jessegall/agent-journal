<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Frontend;

use Override;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\VueElement;
use Tests\Architecture\Support\VueTemplateReader;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Finds a button element written outside the base of all buttons.
 *
 * @extends CodeValidator<string>
 */
final readonly class ButtonElementValidator extends CodeValidator
{
    /**
     * The base.
     */
    private const string BASE = 'BaseButton.vue';

    // ----------[ Rule ]----------

    #[Override]
    public function key(): string
    {
        return 'button-element:1';
    }

    #[Override]
    public function codeFiles(): array
    {
        return [
            base_path('tests/Architecture/Support/VueElement.php'),
            base_path('tests/Architecture/Support/VueTemplateReader.php'),
        ];
    }

    #[Override]
    public function fileNames(): array
    {
        return [
            '*.vue',
        ];
    }

    #[Override]
    public function paths(): array
    {
        return [
            base_path('resources/js'),
            base_path('domain'),
        ];
    }

    #[Override]
    public function collect(ParsedFile $file): array
    {
        if (basename($file->path) === self::BASE) {
            return [];
        }

        $path = substr($file->path, strlen(base_path()) + 1);
        $elements = VueTemplateReader::templateOf($file->code)?->withDescendants() ?? [];
        $buttons = array_filter($elements, static fn (VueElement $element): bool => $element->tag === 'button');

        return array_values(array_map(static fn (VueElement $button): string => "{$path}:{$button->line}", $buttons));
    }

    #[Override]
    public function message(): string
    {
        return 'Use PrimaryButton, SecondaryButton, GhostButton, DangerButton, CardButton or IconButton from @components/button; a button '
            .'with a look of its own stands on BaseButton.';
    }

    // ----------[ Tests ]----------

    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new FixtureCase(
                        'a button element is found, a button component is fine',
                        [
                            'tests/Fixtures/ButtonElement/NoteActions.vue',
                        ],
                        [
                            'tests/Fixtures/ButtonElement/NoteActions.vue:10',
                        ],
                    ),
                ];
            }
        };
    }
}
