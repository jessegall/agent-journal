<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\CodeStyle;

use Override;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Validators\CodeStyle\MultilineStatementSpacingValidator;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * Fixes what MultilineStatementSpacingValidator finds: sets each multi-line statement apart from its siblings by blank
 * lines. A file an earlier tool of the run changed is left for the next run.
 */
final class MultilineStatementSpacer extends RefactorTool
{
    // ----------[ Steps ]----------

    #[Override]
    protected function steps(): array
    {
        return [
            $this->spaceStatements(...),
        ];
    }

    private function spaceStatements(CodebaseTree $tree): void
    {
        foreach ($tree->files() as $file) {
            if ($file->committedCode() !== $file->code) {
                continue;
            }

            $lines = explode("\n", $file->code);
            $crowded = MultilineStatementSpacingValidator::crowdedLinesIn($file->statements);
            rsort($crowded);

            foreach ($crowded as $line) {
                array_splice($lines, $line - 1, 0, ['']);
            }

            $file->rewriteText(implode("\n", $lines));
        }
    }

    // ----------[ Tests ]----------

    /**
     * The tool's fixtures: each multi-line statement stands apart by blank lines.
     */
    #[Override]
    public static function tests(): RefactorToolTestCase
    {
        return new class extends RefactorToolTestCase
        {
            /**
             * @return list<ToolFixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new ToolFixtureCase(
                        'each multi-line statement stands apart by blank lines',
                        new MultilineStatementSpacer(),
                        ['tests/Fixtures/RefactorTools/MultilineStatements/Basket.php'],
                    ),
                ];
            }
        };
    }
}
