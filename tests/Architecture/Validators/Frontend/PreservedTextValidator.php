<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Frontend;

use Override;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\VueElement;
use Tests\Architecture\Support\VueTemplateReader;
use Tests\Architecture\Support\VueText;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Finds an element that keeps the line breaks of its text while the value stands between its tags, where the formatter puts it on a
 * line of its own and the added space shows.
 *
 * @extends CodeValidator<string>
 */
final readonly class PreservedTextValidator extends CodeValidator
{
    /**
     * The preserved.
     */
    private const string PRESERVED = 'whitespace-pre';

    // ----------[ Rule ]----------

    #[Override]
    public function key(): string
    {
        return 'preserved-text:1';
    }

    #[Override]
    public function codeFiles(): array
    {
        return [
            base_path('tests/Architecture/Support/VueElement.php'),
            base_path('tests/Architecture/Support/VueTemplateReader.php'),
            base_path('tests/Architecture/Support/VueText.php'),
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
        $path = substr($file->path, strlen(base_path()) + 1);
        $elements = VueTemplateReader::templateOf($file->code)?->withDescendants() ?? [];
        $found = array_filter($elements, self::showsValueInside(...));

        return array_values(array_map(static fn (VueElement $element): string => "{$path}:{$element->line}", $found));
    }

    #[Override]
    public function message(): string
    {
        return 'Give an element that keeps line breaks its text with v-text, so no space of the template shows in it.';
    }

    private static function showsValueInside(VueElement $element): bool
    {
        $classes = ($element->attribute('class')->value ?? '').($element->attribute(':class')->value ?? '');

        return str_contains($classes, self::PRESERVED) && array_any(
            $element->children,
            static fn (VueElement|VueText $child): bool => $child instanceof VueText && str_contains($child->text, '{{'),
        );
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
                        'a value between the tags is found, one given with v-text and one in an ordinary element are fine',
                        [
                            'tests/Fixtures/PreservedText/NoteText.vue',
                        ],
                        [
                            'tests/Fixtures/PreservedText/NoteText.vue:9',
                        ],
                    ),
                ];
            }
        };
    }
}
