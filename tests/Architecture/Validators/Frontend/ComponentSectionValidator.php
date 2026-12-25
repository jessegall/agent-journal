<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Frontend;

use Override;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\ComponentScript;
use Tests\Architecture\Support\ScriptSection;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\Frontend\ComponentSectioner;

/**
 * Finds a component whose script does not stand in its sections, or that holds a comment besides its description and the dividers.
 *
 * @extends CodeValidator<string>
 */
final readonly class ComponentSectionValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    #[Override]
    public function key(): string
    {
        return 'component-sections:4';
    }

    #[Override]
    public function codeFiles(): array
    {
        return [
            base_path('tests/Architecture/Support/ComponentScript.php'),
            base_path('tests/Architecture/Support/ScriptSection.php'),
            base_path('tests/Architecture/Support/ScriptStatement.php'),
        ];
    }

    #[Override]
    public function fileNames(): array
    {
        return ['*.vue'];
    }

    #[Override]
    public function paths(): array
    {
        return [base_path('resources/js'), base_path('domain')];
    }

    #[Override]
    public function collect(ParsedFile $file): array
    {
        if (ComponentScript::tidied($file->code) === $file->code) {
            return [];
        }

        $path = substr($file->path, strlen(base_path()) + 1);

        return [
            $path,
            ...array_map(static fn (string $conflict): string => "{$path}:{$conflict}", ComponentScript::of($file->code)?->conflicts() ?? []),
        ];
    }

    #[Override]
    public function message(): string
    {
        return 'A component holds no comment but its description and the dividers of its sections: '.implode(', ', ScriptSection::titles()).'. Sort them '
            .'with php tools/refactor component-sections --apply. A value that uses what a later section declares is written anew first';
    }

    #[Override]
    public function fixingTool(): RefactorTool
    {
        return new ComponentSectioner();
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
                        'a script out of order is found, with what keeps it from being sorted',
                        ['tests/Fixtures/ComponentSections'],
                        [
                            'tests/Fixtures/ComponentSections/Handed.vue',
                            'tests/Fixtures/ComponentSections/Handed.vue:11: count uses longWords',
                            'tests/Fixtures/ComponentSections/Mixed.vue',
                            'tests/Fixtures/ComponentSections/Waiting.vue',
                            'tests/Fixtures/ComponentSections/Waiting.vue:10: words uses startWords',
                        ],
                    ),
                ];
            }
        };
    }
}
