<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Frontend;

use Override;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\ConstantName;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\Frontend\ConstantRenamer;

/**
 * Finds a constant of a component that is not written in capitals.
 *
 * @extends CodeValidator<string>
 */
final readonly class ConstantNameValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    #[Override]
    public function key(): string
    {
        return 'constant-names:1';
    }

    #[Override]
    public function codeFiles(): array
    {
        return [
            base_path('tests/Architecture/Support/ComponentScript.php'),
            base_path('tests/Architecture/Support/ConstantName.php'),
            base_path('tests/Architecture/Support/ScriptSection.php'),
            base_path('tests/Architecture/Support/ScriptStatement.php'),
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
        $renames = ConstantName::renamesIn($file->code);

        return array_map(
            static fn (string $name, string $constant): string => "{$path}: {$name} becomes {$constant}",
            array_keys($renames),
            array_values($renames),
        );
    }

    #[Override]
    public function message(): string
    {
        return 'Write a constant in capitals, such as SEARCH_DELAY. Rename them all with php tools/refactor constant-names --apply';
    }

    #[Override]
    public function fixingTool(): RefactorTool
    {
        return new ConstantRenamer();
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
                        'a constant in small letters is found, one in capitals and a value that can change are fine',
                        [
                            'tests/Fixtures/ConstantNames/NoteLimit.vue',
                        ],
                        [
                            'tests/Fixtures/ConstantNames/NoteLimit.vue: lineLimit becomes LINE_LIMIT',
                        ],
                    ),
                ];
            }
        };
    }
}
