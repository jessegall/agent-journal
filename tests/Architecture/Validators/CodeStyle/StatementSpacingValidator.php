<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\CodeStyle;

use Override;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\StatementSpacing;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\CodeStyle\StatementSpacer;

/**
 * Two statements that do not belong together and have no blank line between them. Each fault is "line<TAB>a blank line is
 * missing after this line".
 *
 * @extends CodeValidator<string>
 */
final readonly class StatementSpacingValidator extends CodeValidator
{
    // ----------[ Rule ]----------

    #[Override]
    public function key(): string
    {
        return 'statement-spacing:1';
    }

    #[Override]
    public function codeFiles(): array
    {
        return [
            base_path('tests/Architecture/Support/StatementSpacing.php'),
        ];
    }

    #[Override]
    public function collect(ParsedFile $file): array
    {
        $lines = StatementSpacing::linesNeedingBlankAfter($file->statements);

        return array_map(static fn (int $line): string => "{$line}\ta blank line is missing after this line", $lines);
    }

    #[Override]
    public function message(): string
    {
        return 'Put a blank line between statements that do not belong together: sets on one object, locals, calls of one '
            .'verb and a run of calls on one object do. Fix them all with php tools/refactor statement-spacing --apply';
    }

    #[Override]
    public function fixingTool(): RefactorTool
    {
        return new StatementSpacer();
    }

    // ----------[ Tests ]----------

    /**
     * Statements of another sort, two calls of different verbs and a statement of several lines are found; every group that
     * belongs together is not.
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
                $missing = 'a blank line is missing after this line';

                return [
                    new FixtureCase(
                        'statements that do not belong together are found, groups are not',
                        ['tests/Fixtures/StatementSpacing/Workshop.php'],
                        [
                            "13\t{$missing}",
                            "14\t{$missing}",
                            "16\t{$missing}",
                            "17\t{$missing}",
                            "33\t{$missing}",
                            "40\t{$missing}",
                            "45\t{$missing}",
                            "47\t{$missing}",
                            "58\t{$missing}",
                            "60\t{$missing}",
                        ],
                        leftAfterTool: [],
                    ),
                ];
            }
        };
    }
}
