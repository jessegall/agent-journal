<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\CodeStyle;

use Override;
use PhpParser\Node\Stmt;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Validators\CodeStyle\BlankLineAfterBlockValidator;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * Fixes what BlankLineAfterBlockValidator finds: leaves a blank line after each block a statement follows. A file an
 * earlier tool of the run changed is left for the next run.
 */
final class BlankLineAfterBlockWriter extends RefactorTool
{
    // ----------[ Steps ]----------

    #[Override]
    protected function steps(): array
    {
        return [
            $this->spaceBlocks(...),
        ];
    }

    private function spaceBlocks(CodebaseTree $tree): void
    {
        foreach ($tree->files() as $file) {
            if ($file->committedCode() !== $file->code) {
                continue;
            }

            $code = $file->code;
            $lines = explode("\n", $code);
            $crowded = BlankLineAfterBlockValidator::crowdedIn($file->statements, $code);
            $belowBraces = array_unique(array_map(static fn (object $statement): int => $statement->getStartLine(), $crowded));
            rsort($belowBraces);

            foreach ($belowBraces as $line) {
                $firstLine = self::firstLineAbove($crowded, $line);
                array_splice($lines, $firstLine - 1, 0, ['']);
            }

            $file->rewriteText(implode("\n", $lines));
        }
    }

    /**
     * The first line, comments included, of the crowded statement that starts on the line.
     *
     * @param  list<Stmt>  $crowded
     */
    private static function firstLineAbove(array $crowded, int $line): int
    {
        foreach ($crowded as $statement) {
            if ($statement->getStartLine() === $line) {
                $comments = $statement->getComments();

                if ($comments === []) {
                    return $line;
                }

                return $comments[0]->getStartLine();
            }
        }

        return $line;
    }

    // ----------[ Tests ]----------

    /**
     * The tool's fixtures: a blank line follows each block a statement follows.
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
                        'a blank line follows each block a statement follows',
                        new BlankLineAfterBlockWriter(),
                        ['tests/Fixtures/RefactorTools/BlankLinesAfterBlocks/Counter.php'],
                    ),
                ];
            }
        };
    }
}
