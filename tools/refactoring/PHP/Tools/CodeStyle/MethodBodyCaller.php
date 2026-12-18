<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\CodeStyle;

use Override;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\Expression;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Support\MethodBodyRun;
use Tests\Architecture\Support\MethodBodyRunFinder;
use Tools\Refactoring\PHP\Support\AllowsEveryFile;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Fixes what MethodBodyRunValidator finds: each run of statements that repeats a method of its class becomes one call
 * of that method with the run's values. Run as php tools/refactor method-body-calls [--apply].
 */
final class MethodBodyCaller extends RefactorTool
{

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->callMethods(...),
        ];
    }

    /**
     * Replaces every run with the call of the method it repeats.
     */
    #[AllowsEveryFile('any class may repeat the body of one of its methods')]
    private function callMethods(CodebaseTree $tree): void
    {
        foreach ($tree->files() as $file) {
            foreach ($file->nodesOf(Class_::class) as $class) {
                foreach (MethodBodyRunFinder::runsOf($class) as $run) {
                    self::replaceRun($file, $run);
                }
            }
        }
    }

    /**
     * Puts the call in the place of the run's statements.
     */
    private static function replaceRun(TreeFile $file, MethodBodyRun $run): void
    {
        $first = $run->statements[0];
        $parent = $first->getAttribute('parent');
        $position = array_search($first, array_values($parent->stmts), true);

        if ($position === false) {
            return;
        }

        $call = new Expression(self::callOf($run));

        $call->setAttribute('comments', $first->getAttribute('comments', []));

        array_splice($parent->stmts, $position, count($run->statements), [$call]);

        $file->markChanged();
    }

    /**
     * The call of the method with the run's values, on $this or on self.
     */
    private static function callOf(MethodBodyRun $run): MethodCall|StaticCall
    {
        $arguments = array_map(static fn ($value): Arg => new Arg($value), $run->arguments);

        if ($run->isStatic) {
            return new StaticCall(new Name('self'), $run->method, $arguments);
        }

        return new MethodCall(new Variable('this'), $run->method, $arguments);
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
                        'statements that repeat a method of the class become its call',
                        new MethodBodyCaller(),
                        [
                            'tests/Fixtures/RefactorTools/MethodBodyCalls/Shelf.php',
                        ],
                    ),
                ];
            }
        };
    }
}
