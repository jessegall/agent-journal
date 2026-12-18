<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Stmt;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Expression;

/**
 * Finds three or more statements in a row that each clear one of the model's columns, $this->folder->clear(), which
 * one $this->clearAll(...) call says.
 */
final class ClearRunReader
{
    /**
     * The fewest clears in a row that make one call.
     */
    public const int SMALLEST_RUN = 3;

    /**
     * Each run of clears in the method's statement lists, as the statements in order.
     *
     * @param  ClassMethod  $method
     * @return list<list<Expression>>
     */
    public static function runsIn(ClassMethod $method): array
    {
        $runs = [];
        $lists = MethodBodyRunFinder::statementListsOf($method);

        foreach ($lists as $statements) {
            array_push($runs, ...self::runsOf(array_values($statements)));
        }

        return $runs;
    }

    /**
     * The runs of clears among one list of statements.
     *
     * @param  list<Stmt>  $statements
     * @return list<list<Expression>>
     */
    private static function runsOf(array $statements): array
    {
        $runs = [];
        $run = [];

        foreach ([
            ...$statements,
            null,
        ] as $statement) {
            if ($statement instanceof Expression && self::clearedColumnOf($statement) !== null) {
                $run[] = $statement;

                continue;
            }

            if (count($run) >= self::SMALLEST_RUN) {
                $runs[] = $run;
            }

            $run = [];
        }

        return $runs;
    }

    /**
     * Whether the column is one of the model's own, $this->column.
     */
    private static function isModelColumn(PropertyFetch $column): bool
    {
        return $column->var instanceof Variable && $column->var->name === 'this';
    }

    /**
     * The column the statement clears, $x->column->clear(); none for any other statement.
     */
    public static function clearedColumnOf(Expression $statement): PropertyFetch|null
    {
        $call = $statement->expr;

        $isClear = $call instanceof MethodCall && $call->name instanceof Identifier && $call->name->toString() === 'clear'
            && $call->args === [] && $call->var instanceof PropertyFetch && self::isModelColumn($call->var);

        if ($isClear) {
            return $call->var;
        }

        return null;
    }
}
