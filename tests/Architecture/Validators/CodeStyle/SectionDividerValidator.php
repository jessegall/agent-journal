<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\CodeStyle;

use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\SectionDividerSyntax;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\CodeStyle\SectionDividerWriter;

/**
 * A comment that divides a class into sections is written // ----------[ Name ]----------, its name one word, two at
 * most. Each fault is "line<TAB>why".
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class SectionDividerValidator extends ArchitectureValidator
{
    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'section-divider:1';
    }

    public function codeFiles(): array
    {
        return [base_path('tests/Architecture/Support/SectionDividerSyntax.php')];
    }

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

        return $faults;
    }

    public function message(): string
    {
        return 'Write each comment that divides a class as // ----------[ Name ]----------, its name one word, two at '
            .'most. Rewrite them with php tools/refactor section-dividers --apply; a name of more words is renamed by hand.';
    }

    public function fixingTool(): RefactorTool
    {
        return new SectionDividerWriter();
    }

    // ----------[ Tests ]----------

    /**
     * A divider of another form and a divider whose name is a sentence are found; the one form with a short name is not.
     */
    public function tests(): ArchitectureValidatorTestCase
    {
        return new class($this) extends ArchitectureValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            public function fixtures(): array
            {
                return [
                    new FixtureCase(
                        'dividers of other forms and names that read as sentences are found',
                        ['tests/Fixtures/SectionDividers/Steps.php'],
                        [
                            "9\tthe divider is not written // ----------[ Name ]----------",
                            "15\tthe divider is not written // ----------[ Name ]----------",
                            "21\tthe divider's name is more than two words",
                        ],
                        leftAfterTool: [
                            "21\tthe divider's name is more than two words",
                        ],
                    ),
                ];
            }
        };
    }
}
