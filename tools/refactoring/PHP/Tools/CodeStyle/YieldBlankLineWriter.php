<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\CodeStyle;

use Override;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Support\YieldSpacing;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * Writes a blank line above and below each statement that yields, leaving one-line yields that follow each other
 * together. Takes no arguments.
 */
final class YieldBlankLineWriter extends RefactorTool
{
    // ----------[ Steps ]----------

    #[Override]
    protected function steps(): array
    {
        return [
            $this->addBlankLines(...),
        ];
    }

    /**
     * Inserts the missing blank lines of every file that yields.
     */
    private function addBlankLines(CodebaseTree $tree): void
    {
        foreach ($tree->files('yield') as $file) {
            $missing = YieldSpacing::linesNeedingBlankAfter($file->statements);

            if ($missing !== []) {
                $file->rewriteText(self::withBlankLinesAfter($file->committedCode(), $missing));
            }
        }
    }

    /**
     * The code with a blank line after each of the line numbers.
     *
     * @param  list<int>  $lineNumbers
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
     * A yield gains blank lines around it, and one-line yields standing together stay together.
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
                        'Each yield stands apart, and one-line yields together stay together.',
                        new YieldBlankLineWriter(),
                        ['tests/Fixtures/RefactorTools/YieldBlankLines/Steps.php'],
                    ),
                ];
            }
        };
    }
}
