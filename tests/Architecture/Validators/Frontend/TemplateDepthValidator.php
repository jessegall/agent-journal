<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Frontend;

use Override;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\TemplateDepth;
use Tests\Architecture\Support\VueTemplateReader;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\Frontend\TemplateFlattener;

/**
 * A Vue template with elements more than six levels deep. Every tag in the file's own template counts, an inner <template>
 * too. Each finding is the file, the line where the seventh level starts, and how deep it gets there.
 *
 * @extends CodeValidator<string>
 */
final readonly class TemplateDepthValidator extends CodeValidator
{
    // ----------[ Rule ]----------

    #[Override]
    public function key(): string
    {
        return 'template-depth:2';
    }

    #[Override]
    public function codeFiles(): array
    {
        return [
            base_path('tests/Architecture/Support/TemplateDepth.php'),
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

        foreach (TemplateDepth::deepMarkupIn(VueTemplateReader::contentOf($file->code)) as $markup) {
            $findings[] = "{$path}:{$markup->element->line}: {$markup->depth} levels deep";
        }

        return $findings;
    }

    #[Override]
    public function message(): string
    {
        return 'A template nests at most '.TemplateDepth::LIMIT.' levels. See which pieces php tools/refactor flat-templates moves to a '
            .'component of their own, give them good names with --list=<file>, then run it with --apply';
    }

    #[Override]
    public function fixingTool(): RefactorTool
    {
        return new TemplateFlattener();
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
