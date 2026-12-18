<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\CodeStyle;

use Override;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\BinaryOp\Coalesce;
use PhpParser\Node\Expr\Closure;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\Throw_;
use PhpParser\Node\FunctionLike;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Expression;
use PhpParser\Node\Stmt\Function_;
use PhpParser\Node\Stmt\If_;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Validators\CodeStyle\TestedFallbackValidator;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Fixes what TestedFallbackValidator finds where the test throws: getOrElse(x) becomes getOrThrow(<exception>) and ??
 * x becomes ?? throw <exception>, and the test goes. A test that returns is left for the user to fix. Takes no arguments.
 */
final class TestedFallbackRemover extends RefactorTool
{

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->throwOnce(...),
        ];
    }

    /**
     * Rewrites each fallback whose test only throws, the last first so the positions stay right.
     */
    private function throwOnce(CodebaseTree $tree): void
    {
        foreach ($tree->files(['getOrElse', '??']) as $file) {
            foreach ($file->nodesOf(FunctionLike::class) as $holder) {
                if (! $holder instanceof ClassMethod && ! $holder instanceof Function_ && ! $holder instanceof Closure) {
                    continue;
                }

                $found = array_reverse(TestedFallbackValidator::testedFallbacksIn($holder->stmts ?? []), true);

                foreach (array_keys($found) as $position) {
                    $this->rewrite($file, $holder, $position);
                }
            }
        }
    }

    /**
     * Puts the thrown exception into the fallback made at the position, and drops the test after it.
     */
    private function rewrite(TreeFile $file, ClassMethod|Function_|Closure $holder, int $position): void
    {
        $made = $holder->stmts[$position];
        $test = $holder->stmts[$position + 1];
        $assign = $made instanceof Expression ? $made->expr : null;
        $exception = $test instanceof If_ ? TestedFallbackValidator::thrownBy($test) : null;

        if (! $assign instanceof Assign || $exception === null) {
            return;
        }

        $value = $assign->expr;

        $assign->expr = match (true) {
            $value instanceof MethodCall => new MethodCall($value->var, 'getOrThrow', [new Arg($exception)]),
            $value instanceof Coalesce => new Coalesce($value->left, new Throw_($exception)),
            default => $value,
        };

        array_splice($holder->stmts, $position + 1, 1);

        $file->markChanged();
    }

    // ----------[ Tests ]----------

    /**
     * A fallback tested away only to throw is written once, and nothing else changes.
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
                        'The fallback throws once.',
                        new TestedFallbackRemover(),
                        [
                            'tests/Fixtures/RefactorTools/TestedFallbacks/Shelves.php',
                        ],
                    ),
                ];
            }
        };
    }
}
