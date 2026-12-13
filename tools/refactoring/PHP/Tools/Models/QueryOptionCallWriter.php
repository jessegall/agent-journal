<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Models;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\Closure;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Function_;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Validators\Models\FirstWrappedInOptionValidator;
use Tools\Refactoring\PHP\Steps\UnusedImportDropper;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Fixes what FirstWrappedInOptionValidator finds: each model query read with first() and wrapped in
 * Option::fromValue, itself or through a local used for nothing else, becomes the query's option() call, and the
 * local goes. Takes no arguments.
 */
final class QueryOptionCallWriter extends RefactorTool
{

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->callOption(...),
            UnusedImportDropper::class,
        ];
    }

    /**
     * Rewrites every wrapped first() of the tree to option().
     */
    private function callOption(CodebaseTree $tree): void
    {
        foreach ($tree->files(['fromValue']) as $file) {
            foreach ($file->nodesOf(Class_::class) as $class) {
                foreach (FirstWrappedInOptionValidator::wrapsIn($class) as $wrap) {
                    $this->rewrite($file, $class, $wrap);
                }
            }
        }
    }

    /**
     * Puts the query's option() call in the wrap's place, and drops the local the first() was kept in.
     */
    private function rewrite(TreeFile $file, Class_ $class, StaticCall $wrap): void
    {
        $wrapped = $wrap->getArgs()[0]->value;
        $assign = $wrapped instanceof Variable ? FirstWrappedInOptionValidator::onlyAssignOf($wrap, $wrapped) : null;
        $first = FirstWrappedInOptionValidator::queryReadBy($wrap, $class);

        if ($first === null) {
            return;
        }

        $option = new MethodCall($first->var, 'option');

        if ($assign !== null && $wrap->getAttribute('parent') instanceof MethodCall) {
            $this->keepOptionInLocal($file, $assign, $option, $wrap);

            return;
        }

        $file->replace($wrap, $option);

        if ($assign !== null) {
            $this->dropStatement($file, $assign->getAttribute('parent'));
        }
    }

    /**
     * Keeps the local, now holding the query's option(), where more calls follow the wrap, so the chain stays short.
     */
    private function keepOptionInLocal(TreeFile $file, Assign $assign, MethodCall $option, StaticCall $wrap): void
    {
        $file->replace($assign->expr, $option);
        $file->replace($wrap, $assign->var);
    }

    /**
     * Takes the statement out of the list it stands in.
     */
    private function dropStatement(TreeFile $file, Node $statement): void
    {
        $function = $statement->getAttribute('parent');

        if (! $function instanceof ClassMethod && ! $function instanceof Function_ && ! $function instanceof Closure) {
            return;
        }

        $statements = (array) $function->stmts;
        $position = array_search($statement, $statements, true);

        if (! is_int($position)) {
            return;
        }

        array_splice($statements, $position, 1);

        $function->stmts = $statements;

        $file->markChanged();
    }

    // ----------[ Tests ]----------

    /**
     * A wrapped first() becomes option(), and the local it was kept in goes.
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
                        'A query or relation read with first() and wrapped calls option(); a list and a reused local stay.',
                        new QueryOptionCallWriter(),
                        [
                            'tests/Fixtures/RefactorTools/QueryOptionCalls/Shelf.php',
                        ],
                    ),
                ];
            }
        };
    }
}
