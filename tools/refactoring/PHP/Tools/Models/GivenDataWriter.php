<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Models;

use Override;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Expression;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Support\GivenDataReader;
use Tools\Refactoring\PHP\Steps\UnusedImportDropper;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * Turns the plain sets of a model's method that takes a Data, each alone or behind a check on Optional, into one
 * $this->fillFromData($data) before the first column of the Data the method sets, when the method sets the column of
 * every value of the Data, by hand or worked out; a value worked out is set again after the call. Then moves that call
 * before the columns the method sets itself. A method that leaves a value out, changes one or asserts one stays. Takes
 * no arguments.
 */
final class GivenDataWriter extends RefactorTool
{

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->setWholeData(...),
            $this->fillNamedColumns(...),
            $this->moveCallsUp(...),
            UnusedImportDropper::class,
        ];
    }

    /**
     * Puts one call in place of the sets of every method that sets the column of each value of its Data.
     */
    private function setWholeData(CodebaseTree $tree): void
    {
        foreach ($tree->files(['extends RootModel', 'extends ChildModel']) as $file) {
            foreach (GivenDataReader::methodsIn($file->statements) as ['method' => $method, 'variable' => $variable, 'data' => $data]) {
                $fillable = GivenDataReader::fillableSetsOf($method, $variable, $data);

                if ($fillable !== null) {
                    $method->stmts = self::withoutSets($method, $fillable['before'], $fillable['sets'], $variable);

                    $file->markChanged();
                }
            }
        }
    }

    /**
     * Turns each run of hand sets of the Data's values on one object into one fillColumnsFrom call that names them.
     */
    private function fillNamedColumns(CodebaseTree $tree): void
    {
        foreach ($tree->files(['extends RootModel', 'extends ChildModel']) as $file) {
            foreach (GivenDataReader::methodsIn($file->statements) as ['method' => $method, 'variable' => $variable]) {
                foreach (self::runsOf(GivenDataReader::handSetStatementsOf($method, $variable)) as $run) {
                    self::joinRun($run, $variable);

                    $file->markChanged();
                }
            }
        }
    }

    /**
     * The hand sets grouped into runs: sets that stand one after another in one list, on the same object.
     *
     * @param  list<array{statement: Expression, target: Expr, value: string}>  $sets
     * @return list<non-empty-list<array{statement: Expression, target: Expr, value: string}>>
     */
    private static function runsOf(array $sets): array
    {
        $runs = [];
        $run = [];

        foreach ($sets as $set) {
            $last = $run === [] ? null : $run[array_key_last($run)];

            if ($last !== null && ! self::follows($last, $set)) {
                $runs[] = $run;

                $run = [];
            }

            $run[] = $set;
        }

        if ($run !== []) {
            $runs[] = $run;
        }

        return $runs;
    }

    /**
     * Whether the set stands right after the other one, in the same list, on the same object.
     *
     * @param  array{statement: Expression, target: Expr, value: string}  $last
     * @param  array{statement: Expression, target: Expr, value: string}  $set
     * @return bool
     */
    private static function follows(array $last, array $set): bool
    {
        $parent = $last['statement']->getAttribute('parent');
        $siblings = $parent instanceof Node && property_exists($parent, 'stmts') ? array_values($parent->stmts) : [];
        $place = array_search($last['statement'], $siblings, true);
        $isNext = $place !== false && ($siblings[$place + 1] ?? null) === $set['statement'];

        return $isNext && self::nameOfTarget($last['target']) === self::nameOfTarget($set['target']);
    }

    /**
     * The name of the object a set writes to: the variable it is, such as this or operation.
     */
    private static function nameOfTarget(Expr $target): string|null
    {
        if ($target instanceof Variable && is_string($target->name)) {
            return $target->name;
        }

        return null;
    }

    /**
     * Puts one fillColumnsFrom call in the place of the run's first set and removes the others.
     *
     * @param  non-empty-list<array{statement: Expression, target: Expr, value: string}>  $run
     * @param  string  $variable
     */
    private static function joinRun(array $run, string $variable): void
    {
        $arguments = [
            new Arg(new Variable($variable)),
        ];

        foreach ($run as $set) {
            $arguments[] = new Arg(new String_($set['value']));
        }

        $first = $run[0]['statement'];
        $parent = $first->getAttribute('parent');
        $place = (int) array_search($first, $parent->stmts, true);
        $call = new Expression(new MethodCall($run[0]['target'], 'fillColumnsFrom', $arguments));

        array_splice($parent->stmts, $place, count($run), [$call]);
    }

    /**
     * Puts each fillFromData before the columns its method sets, unless one of them is a value of the Data too, such as a
     * default a given value replaces.
     */
    private function moveCallsUp(CodebaseTree $tree): void
    {
        foreach ($tree->files(['fillFromData']) as $file) {
            foreach (GivenDataReader::methodsIn($file->statements) as ['method' => $method, 'data' => $data]) {
                $late = GivenDataReader::lateCallIn($method);

                if ($late === null || self::setsOneOf($late['sets'], GivenDataReader::columnsOf($data))) {
                    continue;
                }

                $others = array_values(array_filter($method->stmts ?? [], static fn (Stmt $statement): bool => $statement !== $late['call']));
                $start = (int) array_search($late['sets'][0], $others, true);

                array_splice($others, $start, 0, [$late['call']]);

                $method->stmts = $others;

                $file->markChanged();
            }
        }
    }

    /**
     * Whether one of the statements sets one of the columns.
     *
     * @param  list<Expression>  $sets
     * @param  list<string>  $columns
     * @return bool
     */
    private static function setsOneOf(array $sets, array $columns): bool
    {
        foreach ($sets as $set) {
            $column = $set->expr instanceof Assign && $set->expr->var instanceof PropertyFetch ? $set->expr->var->name : null;

            if ($column instanceof Identifier && in_array($column->toString(), $columns, true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * The statements of the method with one call before the first set of a column of the Data and without the sets by
     * hand.
     *
     * @param  ClassMethod  $method
     * @param  Stmt  $before
     * @param  non-empty-list<Stmt>  $sets
     * @param  string  $variable
     * @return list<Stmt>
     */
    private static function withoutSets(ClassMethod $method, Stmt $before, array $sets, string $variable): array
    {
        $model = new Variable(GivenDataReader::modelSetBy($sets[0]));
        $call = new Expression(new MethodCall($model, 'fillFromData', [new Arg(new Variable($variable))]));
        $statements = [];

        foreach ($method->stmts ?? [] as $statement) {
            if ($statement === $before) {
                $statements[] = $call;
            }

            if (! in_array($statement, $sets, true)) {
                $statements[] = $statement;
            }
        }

        return $statements;
    }

    // ----------[ Tests ]----------

    /**
     * The sets of a whole Data become one call, also beside a value worked out; a set of a part of it stays.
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
                        'The plain sets of a whole Data become one fillFromData.',
                        new GivenDataWriter(),
                        [
                            'tests/Fixtures/RefactorTools/GivenData/Shelf.php',
                        ],
                    ),
                    new ToolFixtureCase(
                        'A fillFromData after other columns moves before them, but not over a default.',
                        new GivenDataWriter(),
                        [
                            'tests/Fixtures/RefactorTools/GivenData/Bookcase.php',
                        ],
                    ),
                    new ToolFixtureCase(
                        'A value set by hand beside a value worked out becomes one fillFromData before them; a set of only some values stays.',
                        new GivenDataWriter(),
                        [
                            'tests/Fixtures/RefactorTools/GivenData/Ledger.php',
                        ],
                    ),
                ];
            }
        };
    }
}
