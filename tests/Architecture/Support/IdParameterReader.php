<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\BinaryOp;
use PhpParser\Node\Expr\BinaryOp\Equal;
use PhpParser\Node\Expr\BinaryOp\Identical;
use PhpParser\Node\Expr\BinaryOp\NotEqual;
use PhpParser\Node\Expr\BinaryOp\NotIdentical;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Support\ScanCache\NodeIndex;

/**
 * Reads which parameters of a method hold an id of another record, whatever they are called: a name that says id, or a
 * plain value or Option the method writes into an id column or compares with an id. A record, such as an Actor whose
 * key is written, holds none, and the row's own $id is left out.
 */
final readonly class IdParameterReader
{
    /**
     * The methods that give the id of a record or of an actor.
     */
    public const array ID_METHODS = ['getKey', 'actorId'];

    /**
     * The types of a parameter that can hold an id: a plain value, an Option of one, or none written.
     */
    private const array ID_TYPES = ['', 'string', 'int', 'array', 'Option'];

    /**
     * The calls that turn the value they are made on into another, such as a record into its id.
     */
    private const array MAPPING_CALLS = ['map', 'flatMap'];

    /**
     * The parameters that hold an id, each with why: "the id <name>" or "<name> as <column>".
     *
     * @param  ClassMethod  $method
     * @return array<string, string>
     */
    public static function idsOf(ClassMethod $method): array
    {
        $parameters = [];

        foreach ($method->params as $parameter) {
            $name = self::nameOf($parameter);

            if ($name !== 'id' && in_array(self::typeOf($parameter), self::ID_TYPES, true)) {
                $parameters[$name] = $parameter;
            }
        }

        $ids = [];

        foreach ($parameters as $name => $parameter) {
            if (self::namesAnId($name)) {
                $ids[$name] = "the id {$name}";
            }
        }

        foreach (NodeIndex::findInstanceOf($method->stmts ?? [], Assign::class) as $assign) {
            $column = self::idColumnOf($assign->var);
            $source = self::rootVariableOf($assign->expr);

            if ($column !== '' && isset($parameters[$source]) && ! isset($ids[$source])) {
                $ids[$source] = "{$source} as {$column}";
            }
        }

        foreach (NodeIndex::findInstanceOf($method->stmts ?? [], BinaryOp::class) as $comparison) {
            $sides = self::idComparedOf($comparison);

            foreach ($sides as $source => $column) {
                if (isset($parameters[$source]) && ! isset($ids[$source])) {
                    $ids[$source] = "{$source} as {$column}";
                }
            }
        }

        return $ids;
    }

    /**
     * Whether the name says it holds an id or ids.
     */
    private static function namesAnId(string $name): bool
    {
        return str_ends_with($name, 'Id') || str_ends_with($name, 'Ids');
    }

    /**
     * The id column the expression names, such as inbox_id or id; empty for anything else.
     */
    private static function idColumnOf(Expr $expression): string
    {
        $isIdCall = $expression instanceof MethodCall && $expression->name instanceof Identifier
            && in_array($expression->name->toString(), self::ID_METHODS, true);

        if ($isIdCall) {
            return 'getKey()';
        }

        if ($expression instanceof PropertyFetch && $expression->name instanceof Identifier) {
            $column = $expression->name->toString();

            if ($column === 'id' || str_ends_with($column, '_id')) {
                return $column;
            }

            return '';
        }

        return '';
    }

    /**
     * The variable compared with an id column, keyed by its name, from an equality of the two.
     *
     * @param  BinaryOp  $comparison
     * @return array<string, string>
     */
    private static function idComparedOf(BinaryOp $comparison): array
    {
        $isEquality = $comparison instanceof Identical || $comparison instanceof NotIdentical
            || $comparison instanceof Equal || $comparison instanceof NotEqual;

        if (! $isEquality) {
            return [];
        }

        $leftColumn = self::idColumnOf($comparison->left);
        $rightColumn = self::idColumnOf($comparison->right);

        return array_filter([
            self::rootVariableOf($comparison->right) => $leftColumn,
            self::rootVariableOf($comparison->left) => $rightColumn,
        ], static fn (string $column): bool => $column !== '');
    }

    /**
     * The variable a value is read from, through the calls on it, such as $toolCallId of $toolCallId->get(); empty
     * for any other value, and for a value mapped on the way, which turns a record into its id.
     */
    private static function rootVariableOf(Node $expression): string
    {
        $isMapped = $expression instanceof MethodCall && $expression->name instanceof Identifier
            && in_array($expression->name->toString(), self::MAPPING_CALLS, true);

        if ($isMapped) {
            return '';
        }

        if ($expression instanceof MethodCall) {
            return self::rootVariableOf($expression->var);
        }

        if ($expression instanceof Variable && is_string($expression->name)) {
            return $expression->name;
        }

        return '';
    }

    /**
     * The parameter's name.
     */
    private static function nameOf(Param $parameter): string
    {
        if ($parameter->var instanceof Variable && is_string($parameter->var->name)) {
            return $parameter->var->name;
        }

        return '';
    }

    /**
     * The short name of the parameter's type; empty when it has none, and a nullable type by what it holds.
     */
    private static function typeOf(Param $parameter): string
    {
        $type = $parameter->type instanceof Node\NullableType ? $parameter->type->type : $parameter->type;

        return match (true) {
            $type instanceof Identifier => $type->toString(),
            $type instanceof Name => $type->getLast(),
            $type === null => '',
            default => 'union',
        };
    }
}
