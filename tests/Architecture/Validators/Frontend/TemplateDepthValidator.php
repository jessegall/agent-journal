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
 * A Vue template with elements more than six levels deep. Every tag in the file's own template counts, an inner <template>
 * too. Each finding is the file, the line where the seventh level starts, and how deep it gets there.
 *
 * @extends CodeValidator<string>
 */
final readonly class TemplateDepthValidator extends CodeValidator
{
    private const int LEVEL_LIMIT = 6;

    // ----------[ Rule ]----------

    #[Override]
    public function key(): string
    {
        return 'template-depth:1';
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
        $findings = [];

        foreach (self::tooDeepIn(VueTemplateReader::contentOf($file->code), 1) as $line => $depth) {
            $findings[] = "{$path}:{$line}: {$depth} levels deep";
        }

        return $findings;
    }

    #[Override]
    public function message(): string
    {
        return 'A template nests at most '.self::LEVEL_LIMIT.' levels. Move a piece that is one thing on the screen into a component of '
            .'its own; markup that stands elsewhere too moves with php tools/refactor extract-components --apply';
    }

    /**
     * The line of the first element past the limit in each element at the limit, with the deepest level there.
     *
     * @param  list<VueElement|VueText>  $content
     * @param  int  $level  the level the content stands at
     * @return array<int, int>
     */
    private static function tooDeepIn(array $content, int $level): array
    {
        $elements = array_values(array_filter($content, static fn (VueElement|VueText $node): bool => $node instanceof VueElement));

        if ($elements === []) {
            return [];
        }

        if ($level > self::LEVEL_LIMIT) {
            $depths = array_map(static fn (VueElement $element): int => self::levelsOf($element), $elements);

            return [
                $elements[0]->line => $level - 1 + max($depths),
            ];
        }

        $found = [];

        foreach ($elements as $element) {
            $found += self::tooDeepIn($element->children, $level + 1);
        }

        return $found;
    }

    /**
     * How many levels the element has, itself the first.
     */
    private static function levelsOf(VueElement $element): int
    {
        $depths = array_map(self::levelsOf(...), $element->elements());

        return 1 + max([0, ...$depths]);
    }

    // ----------[ Tests ]----------

    /**
     * A seventh level is found, an inner template counts as one, and six levels are fine.
     */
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
                        'each place where the seventh level starts is found with its depth',
                        ['tests/Fixtures/TemplateDepth/DeepPanel.vue'],
                        [
                            'tests/Fixtures/TemplateDepth/DeepPanel.vue:15: 8 levels deep',
                            'tests/Fixtures/TemplateDepth/DeepPanel.vue:23: 7 levels deep',
                        ],
                    ),
                    new FixtureCase('six levels are fine', ['tests/Fixtures/TemplateDepth/FlatPanel.vue'], []),
                    new FixtureCase('a file without a template has no depth', ['tests/Fixtures/TemplateDepth/NoTemplate.vue'], []),
                ];
            }
        };
    }
}
