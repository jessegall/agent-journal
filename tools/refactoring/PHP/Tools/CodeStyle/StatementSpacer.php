<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\CodeStyle;

use Override;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Support\StatementSpacing;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\ReadsEveryFile;
use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * Writes a blank line between two statements that do not belong together. A blank line that is there already stays. Takes no
 * arguments.
 */
final class StatementSpacer extends RefactorTool
{

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->addBlankLines(...),
        ];
    }

    /**
     * Writes the missing blank lines of every file.
     */
    #[ReadsEveryFile('it lays out every PHP file')]
    private function addBlankLines(CodebaseTree $tree): void
    {
        foreach ($tree->files() as $file) {
            if ($file->committedCode() !== $file->code) {
                continue;
            }

            $missing = StatementSpacing::linesNeedingBlankAfter($file->statements);

            if ($missing !== []) {
                $file->rewriteText(self::withBlankLinesAfter($file->code, $missing));
            }
        }
    }

    /**
     * The code with a blank line after each of the line numbers.
     *
     * @param  string  $code
     * @param  list<int>  $lineNumbers
     * @return string
     */
    private static function withBlankLinesAfter(string $code, array $lineNumbers): string
    {
        $after = array_flip($lineNumbers);
        $written = [];

        foreach (explode("\n", $code) as $index => $line) {
            $written[] = $line;

            if (isset($after[$index + 1])) {
                $written[] = '';
            }
        }

        return implode("\n", $written);
    }

    // ----------[ Tests ]----------

    /**
     * The groups of every method stand apart, and what belongs together stays together.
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
                        'Statements that do not belong together get a blank line between them.',
                        new StatementSpacer(),
                        [
                            'tests/Fixtures/RefactorTools/StatementSpacing/Workshop.php',
                        ],
                    ),
                ];
            }
        };
    }
}
