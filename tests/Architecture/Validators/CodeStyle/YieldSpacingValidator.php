<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\CodeStyle;

use Override;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\YieldSpacing;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\CodeStyle\YieldBlankLineWriter;

/**
 * A statement that yields has a blank line above and below it; one-line yields that follow each other may stand
 * together. Each fault is "line<TAB>a blank line is missing after this line".
 *
 * @extends CodeValidator<string>
 */
final readonly class YieldSpacingValidator extends CodeValidator
{
    // ----------[ Rule ]----------

    #[Override]
    public function key(): string
    {
        return 'yield-spacing:1';
    }

    #[Override]
    public function codeFiles(): array
    {
        return [base_path('tests/Architecture/Support/YieldSpacing.php')];
    }

    #[Override]
    public function collect(ParsedFile $file): array
    {
        $lines = YieldSpacing::linesNeedingBlankAfter($file->statements);

        return array_map(static fn (int $line): string => "{$line}\ta blank line is missing after this line", $lines);
    }

    #[Override]
    public function message(): string
    {
        return 'Put a blank line above and below each statement that yields; one-line yields may stand together. Add '
            .'them all with php tools/refactor yield-blank-lines --apply';
    }

    #[Override]
    public function fixingTool(): RefactorTool
    {
        return new YieldBlankLineWriter();
    }

    // ----------[ Tests ]----------

    /**
     * A yield without blank lines around it is found, and one-line yields standing together are not.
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
                        'a yield without blank lines around it is found, and one-line yields together are not',
                        ['tests/Fixtures/YieldSpacing/Steps.php'],
                        [
                            "13\ta blank line is missing after this line",
                            "15\ta blank line is missing after this line",
                            "19\ta blank line is missing after this line",
                        ],
                        leftAfterTool: [],
                    ),
                ];
            }
        };
    }
}
