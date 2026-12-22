<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\ArrowFunction;
use PhpParser\Node\Expr\Closure;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Return_;
use Tests\Support\ScanCache\NodeIndex;

/**
 * Finds each returned Option::fromValue(...) or new Some(...) of a value that is always there, filtered or filtered
 * out by a closure that never reads the value.
 */
final class SureOptionFilterReader
{
    /**
     * The filters that keep or drop the value.
     */
    private const array FILTERS = [
        'filter' => false,
        'filterNot' => true,
    ];

    /**
     * Every such return in the nodes.
     *
     * @param  Node|array<Node>  $nodes
     * @return list<SureOptionFilter>
     */
    public static function filtersIn(Node|array $nodes): array
    {
        $found = [];

        foreach (NodeIndex::findInstanceOf($nodes, Return_::class) as $statement) {
            $filter = self::filterOf($statement);

            if ($filter !== null) {
                $found[] = $filter;
            }
        }

        return $found;
    }

    /**
     * The filter the return is, or none.
     */
    private static function filterOf(Return_ $statement): SureOptionFilter|null
    {
        $call = $statement->expr;
        $name = $call instanceof MethodCall && $call->name instanceof Identifier ? $call->name->toString() : '';
        $value = $call instanceof MethodCall ? self::sureValueOf($call->var) : null;
        $closure = $call instanceof MethodCall && count($call->args) === 1 && $call->args[0] instanceof Node\Arg ? $call->args[0]->value : null;
        $condition = self::conditionOf($closure);

        if (! isset(self::FILTERS[$name]) || $value === null || $condition === null) {
            return null;
        }

        return new SureOptionFilter($statement, $value, $condition, self::FILTERS[$name]);
    }

    /**
     * The value the Option holds when it is sure to hold one: new Some of anything, or Option::fromValue of a text, a
     * number, a translation, a new object or a class constant.
     */
    private static function sureValueOf(Expr $option): Expr|null
    {
        $isSome = $option instanceof New_ && $option->class instanceof Name && $option->class->getLast() === 'Some';

        $isFromValue = $option instanceof StaticCall && $option->class instanceof Name && $option->class->getLast() === 'Option'
            && $option->name instanceof Identifier && $option->name->toString() === 'fromValue';

        $value = ($isSome || $isFromValue) && isset($option->args[0]) && $option->args[0] instanceof Node\Arg ? $option->args[0]->value : null;

        if ($value === null || $isSome) {
            return $value;
        }

        $isSure = $value instanceof Node\Scalar || $value instanceof New_ || $value instanceof Expr\ClassConstFetch
            || ($value instanceof Expr\FuncCall && $value->name instanceof Name && $value->name->toString() === '__');

        if ($isSure) {
            return $value;
        }

        return null;
    }

    /**
     * The condition of a closure that takes no value or never reads the one it takes; none for any other closure.
     */
    private static function conditionOf(Expr|null $closure = null): Expr|null
    {
        $condition = match (true) {
            $closure instanceof ArrowFunction => $closure->expr,
            $closure instanceof Closure && count($closure->stmts) === 1 && $closure->stmts[0] instanceof Return_ => $closure->stmts[0]->expr,
            default => null,
        };

        if ($condition === null) {
            return null;
        }

        foreach ($closure->params as $parameter) {
            $name = $parameter->var instanceof Variable ? $parameter->var->name : null;
            $reads = NodeIndex::find(
                $condition,
                static fn (Node $node): bool => $node instanceof Variable && $node->name === $name,
            );

            if ($reads !== []) {
                return null;
            }
        }

        return $condition;
    }
}
