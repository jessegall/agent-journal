<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Models;

use Override;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Expression;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Support\ClearRunReader;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Fixes what ClearRunValidator finds: each run of three or more clears becomes one $this->clearAll(...).
 * Run as php tools/refactor clear-all [--apply].
 */
final class ClearAllWriter extends RefactorTool
{
    /**
     * The words of the files that can hold such a run.
     */
    private const array MENTIONS = [
        '->clear();',
    ];

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->joinClears(...),
        ];
    }

    /**
     * Joins every run of clears into one call.
     */
    private function joinClears(CodebaseTree $tree): void
    {
        foreach ($tree->files(self::MENTIONS) as $file) {
            foreach ($file->nodesOf(ClassMethod::class) as $method) {
                foreach (ClearRunReader::runsIn($method) as $run) {
                    self::joinRun($file, $run);
                }
            }
        }
    }

    /**
     * Puts one clearAll call in the place of the run's first statement and removes the others.
     *
     * @param  TreeFile  $file
     * @param  list<Expression>  $run
     */
    private static function joinRun(TreeFile $file, array $run): void
    {
        $arguments = [];

        foreach ($run as $statement) {
            $arguments[] = new Arg(ClearRunReader::clearedColumnOf($statement));
        }

        $parent = $run[0]->getAttribute('parent');
        $position = array_search($run[0], $parent->stmts, true);
        $call = new Expression(new MethodCall(new Variable('this'), 'clearAll', $arguments));

        array_splice($parent->stmts, (int) $position, count($run), [$call]);

        $file->markChanged();
    }

    // ----------[ Tests ]----------

    /**
     * Its fixtures.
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
                        'three clears in a row become one clearAll call',
                        new ClearAllWriter(),
                        [
                            'tests/Fixtures/RefactorTools/ClearAll/Link.php',
                        ],
                    ),
                ];
            }
        };
    }
}
