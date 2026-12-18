<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Models;

use Override;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\Expression;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Support\RepeatedCondition;
use Tests\Architecture\Support\ScopeConditionReader;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Fixes what RepeatedConditionValidator finds: a scope that writes out the whole condition of another scope of its model
 * calls that scope instead, first in its chain, with the values it tested the same columns against. A scope that tests
 * exactly what another does is left for a user, who chooses which one stays. Takes no arguments.
 */
final class RepeatedConditionWriter extends RefactorTool
{
    /**
     * The most scope calls one class is given in a run, so a scope that keeps matching can never loop.
     */
    private const int CALL_LIMIT = 100;

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->callRepeatedScopes(...),
        ];
    }

    /**
     * Makes every scope that writes out another scope's condition call that scope.
     */
    private function callRepeatedScopes(CodebaseTree $tree): void
    {
        foreach ($tree->files(['#[Scope]']) as $file) {
            foreach ($file->nodesOf(ClassLike::class) as $type) {
                $this->callRepeatedScopesOf($file, $type);
            }
        }
    }

    /**
     * Makes the class's scopes call the scopes whose conditions they write out, one at a time, reading the class again
     * after each change.
     */
    private function callRepeatedScopesOf(TreeFile $file, ClassLike $type): void
    {
        for ($count = 0; $count < self::CALL_LIMIT; $count++) {
            $repeats = array_filter(ScopeConditionReader::repeatsOf($type), self::isCallable(...));
            $repeat = array_values($repeats)[0] ?? null;

            if ($repeat === null) {
                return;
            }

            $this->callRepeatedScope($file, $repeat);
        }
    }

    /**
     * Whether the repeat is fixed by calling the other scope: it is no copy, and every value the other scope takes
     * is one the repeating scope tests a column against.
     */
    private static function isCallable(RepeatedCondition $repeat): bool
    {
        return ! $repeat->isCopy && self::argumentsOf($repeat) !== null;
    }

    /**
     * Takes the repeated conditions out of the scope's chains and calls the other scope first in its first chain.
     */
    private function callRepeatedScope(TreeFile $file, RepeatedCondition $repeat): void
    {
        /** @var list<Arg> $arguments */
        $arguments = self::argumentsOf($repeat);
        $scope = $repeat->scope->scope;

        foreach ($repeat->repeated->conditions() as $condition) {
            $call = $repeat->scope->calls[$condition];

            $file->replace($call, $call->var);
        }

        $name = $repeat->repeated->scope->name->toString();
        $statements = (array) $scope->getStmts();
        $first = array_find($statements, self::isQueryStatement(...));

        if ($first instanceof Expression) {
            $first->expr = self::withCallFirst($first->expr, new MethodCall(new Variable('query'), $name, $arguments));
        }

        $scope->stmts = array_values(array_filter($statements, self::isLeftStatement(...)));

        $file->markChanged();
    }

    /**
     * The values the other scope is called with: for each of its parameters, the value the repeating scope tests the
     * same column against; none when one of them is not there.
     *
     * @param  RepeatedCondition  $repeat
     * @return list<Arg>|null
     */
    private static function argumentsOf(RepeatedCondition $repeat): array|null
    {
        $parameters = array_slice($repeat->repeated->scope->params, 1);
        $arguments = [];

        foreach ($parameters as $parameter) {
            $value = null;

            foreach ($repeat->repeated->calls as $condition => $call) {
                if (self::readsVariable($call, $parameter->var)) {
                    $value = self::testedValueOf($repeat->scope->calls[$condition]);
                }
            }

            if (! $value instanceof Expr) {
                return null;
            }

            $arguments[] = new Arg($value);
        }

        return $arguments;
    }

    /**
     * Whether the call tests its column against the variable.
     */
    private static function readsVariable(MethodCall $call, Expr $variable): bool
    {
        $value = self::testedValueOf($call);

        return $variable instanceof Variable && $value instanceof Variable && $value->name === $variable->name;
    }

    /**
     * The value the call tests its column against: its last argument.
     */
    private static function testedValueOf(MethodCall $call): Expr|null
    {
        return array_last($call->getArgs())?->value;
    }

    /**
     * Whether the statement is a chain on the scope's query, or the query alone.
     */
    private static function isQueryStatement(mixed $statement): bool
    {
        $isChain = $statement instanceof Expression && ScopeConditionReader::queryCallsOf($statement->expr) !== [];

        return $isChain || ($statement instanceof Expression && ScopeConditionReader::isQuery($statement->expr));
    }

    /**
     * Whether the statement still does something: a statement that is the query alone is left out.
     */
    private static function isLeftStatement(mixed $statement): bool
    {
        return ! ($statement instanceof Expression && ScopeConditionReader::isQuery($statement->expr));
    }

    /**
     * The chain with the call put first, on the query.
     */
    private static function withCallFirst(Expr $chain, MethodCall $call): Expr
    {
        if (ScopeConditionReader::isQuery($chain)) {
            return $call;
        }

        $innermost = $chain;

        while ($innermost instanceof MethodCall && $innermost->var instanceof MethodCall) {
            $innermost = $innermost->var;
        }

        if ($innermost instanceof MethodCall) {
            $innermost->var = $call;
        }

        return $chain;
    }

    // ----------[ Tests ]----------

    /**
     * {@inheritDoc}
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
                        'A scope that writes out another scope\'s condition calls that scope first, with the value it tested; a copy is left.',
                        new RepeatedConditionWriter(),
                        [
                            'tests/Fixtures/RefactorTools/RepeatedChecks/Run.php',
                        ],
                    ),
                ];
            }
        };
    }
}
