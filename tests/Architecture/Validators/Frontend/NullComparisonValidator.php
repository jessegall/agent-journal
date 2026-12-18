<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Frontend;

use App\Engine\Options\Option;
use Override;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\Vue\NullComparisonReader;
use Tools\Refactoring\PHP\Support\Vue\ScriptTypeReader;
use Tools\Refactoring\PHP\Support\Vue\VueFile;
use Tools\Refactoring\PHP\Tools\Frontend\NullComparisonShortener;

/**
 * Finds a condition of a template that compares a value with null or undefined where the value itself says it.
 *
 * @extends CodeValidator<string>
 */
final readonly class NullComparisonValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    #[Override]
    public function key(): string
    {
        return 'null-comparisons:1';
    }

    #[Override]
    public function codeFiles(): array
    {
        return [
            base_path('tests/Architecture/Support/VueElement.php'),
            base_path('tests/Architecture/Support/VueTemplateReader.php'),
            base_path('tools/refactoring/PHP/Support/Vue/NullComparisonReader.php'),
            base_path('tools/refactoring/PHP/Support/Vue/ScriptTypeReader.php'),
            base_path('tools/refactoring/PHP/Support/Vue/TemplateScope.php'),
            base_path('tools/refactoring/PHP/Support/Vue/VueScript.php'),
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
        [$project, $path] = VueFile::located($file->path) ?: [
            '',
            $file->path,
        ];

        $types = new ScriptTypeReader(static fn (string $module): Option => Option::fromValue(ParsedFile::textOf($project.$module)));
        $findings = [];

        foreach (new NullComparisonReader($types)->comparisonsIn(new VueFile($path, $file->code)) as $comparison) {
            if ($comparison->short !== null) {
                $findings[] = "{$path}:{$comparison->line}: {$comparison->written} is {$comparison->short}";
            }
        }

        return $findings;
    }

    #[Override]
    public function message(): string
    {
        return 'Ask for the value itself. Write them all with php tools/refactor null-comparisons --apply';
    }

    #[Override]
    public function fixingTool(): RefactorTool
    {
        return new NullComparisonShortener();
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
                        'a text and the field of an item are found; a number and a value of an unknown type are fine',
                        [
                            'tests/Fixtures/NullComparisons',
                        ],
                        [
                            'resources/js/components/list/NoteFacts.vue:18: title !== null is title',
                            'resources/js/components/list/NoteFacts.vue:20: line.note === null is !line.note',
                        ],
                    ),
                ];
            }
        };
    }
}
