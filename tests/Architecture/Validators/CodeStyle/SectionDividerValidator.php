<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\CodeStyle;

use Override;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\SectionDividerSyntax;
use Tests\Architecture\Support\SectionLayout;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\CodeStyle\SectionDividerWriter;

/**
 * A comment that divides a class into sections is written // ----------[ Name ]----------, its name one word, two at
 * most. Each fault is "line<TAB>why".
 *
 * @extends CodeValidator<string>
 */
final readonly class SectionDividerValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    #[Override]
    public function key(): string
    {
        return 'section-divider:2';
    }

    #[Override]
    public function codeFiles(): array
    {
        return [
            base_path('tests/Architecture/Support/SectionDividerSyntax.php'),
            base_path('tests/Architecture/Support/SectionLayout.php'),
        ];
    }

    #[Override]
    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (SectionDividerSyntax::dividersIn($file->statements) as $line => $divider) {
            if (! SectionDividerSyntax::hasForm($divider)) {
                $faults[] = "{$line}\tthe divider is not written // ----------[ Name ]----------";
            } elseif (! SectionDividerSyntax::hasShortName($divider)) {
                $faults[] = "{$line}\tthe divider's name is more than two words";
            }
        }

        foreach (SectionLayout::of($file->code, $file->statements)->faults as $line => $fault) {
            $faults[] = "{$line}\t{$fault}";
        }

        return $faults;
    }

    #[Override]
    public function message(): string
    {
        return 'Write each comment that divides a class as // ----------[ Name ]----------, its name one word, two at '
            .'most, with a blank line above and below it, and only where a class has two or more. Rewrite them with php tools/refactor section-dividers --apply; a name of more words is renamed by hand.';
    }

    #[Override]
    public function fixingTool(): RefactorTool
    {
        return new SectionDividerWriter();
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
                        'dividers of other forms and names that read as sentences are found',
                        [
                            'tests/Fixtures/SectionDividers/Steps.php',
                        ],
                        [
                            "9\tthe divider is not written // ----------[ Name ]----------",
                            "15\tthe divider is not written // ----------[ Name ]----------",
                            "21\tthe divider's name is more than two words",
                        ],
                        leftAfterTool: [
                            "22\tthe divider's name is more than two words",
                        ],
                    ),
                    new FixtureCase(
                        'a divider alone in its class and one without its blank lines are found, the one of the tests is not',
                        [
                            'tests/Fixtures/SectionDividers/Alone.php',
                        ],
                        [
                            "9\tthe only divider of its class divides nothing",
                            "10\ta blank line too many at a section or at the start of a class",
                            "18\ta blank line is missing at a divider",
                            "19\ta blank line is missing at a divider",
                            "33\ta blank line too many at a section or at the start of a class",
                        ],
                    ),
                ];
            }
        };
    }
}
