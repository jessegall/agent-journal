<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Expression;
use Tests\Support\ScanCache\NodeIndex;

/**
 * Reads the set-up of a record in a model's static constructor, between new self() and the save: the links it sets,
 * the fill from its Data, its id, the values it copies and the values it works out, which stand in that order.
 */
final class ConstructorOrderReader
{
    /**
     * The place of each kind of set-up statement, first to last.
     */
    public const array ORDER = [
        'link' => 0,
        'fill' => 1,
        'id' => 2,
        'copy' => 3,
        'worked' => 4,
    ];

    /**
     * Each constructor of the model whose set-up is out of order, with its statements and the order they belong in.
     *
     * @param  Class_  $model
     * @return list<array{ClassMethod, list<Stmt>, list<Stmt>}>
     */
    public static function unorderedIn(Class_ $model): array
    {
        $found = [];

        foreach ($model->getMethods() as $method) {
            $setUp = $method->isStatic() ? self::setUpOf($method) : null;

            if ($setUp === null) {
                continue;
            }

            $sorted = self::sorted($setUp['statements'], $setUp['record']);

            if ($sorted !== null && $sorted !== $setUp['statements']) {
                $found[] = [$method, $setUp['statements'], $sorted];
            }
        }

        return $found;
    }

    /**
     * The statements between new self() and the save, and the record's variable; none for a method without both.
     *
     * @param  ClassMethod  $method
     * @return array{statements: list<Stmt>, record: string}|null
     */
    private static function setUpOf(ClassMethod $method): array|null
    {
        $statements = array_values($method->stmts ?? []);
        $record = null;
        $start = null;

        foreach ($statements as $index => $statement) {
            $isNew = $statement instanceof Expression
                && $statement->expr instanceof Assign
                && $statement->expr->expr instanceof New_

                    && $statement->expr->expr->class instanceof Name
                    && in_array($statement->expr->expr->class->toLowerString(), [
                        'self',
                        'static',
                    ], true)
                && $statement->expr->var instanceof Variable && is_string($statement->expr->var->name);

            if ($isNew && $record === null) {
                $record = $statement->expr->var->name;
                $start = $index + 1;
            }

            if ($record !== null && self::typeOf($statement, $record) === 'save') {
                return [
                    'statements' => array_slice($statements, (int) $start, $index - (int) $start),
                    'record' => $record,
                ];
            }
        }

        return null;
    }

    /**
     * The statements in their order, or none when one of them is of no known kind or reads a value set before it.
     *
     * @param  list<Stmt>  $statements
     * @param  string  $record
     * @return list<Stmt>|null
     */
    private static function sorted(array $statements, string $record): array|null
    {
        $ranked = [];

        foreach ($statements as $index => $statement) {
            $type = self::typeOf($statement, $record);

            if (! isset(self::ORDER[$type]) || self::readsRecord($statement, $record)) {
                return null;
            }

            $ranked[] = [self::ORDER[$type], $index, $statement];
        }

        usort($ranked, static fn (array $first, array $second): int => [$first[0], $first[1]] <=> [
            $second[0],
            $second[1],
        ]);

        return array_map(static fn (array $entry): Stmt => $entry[2], $ranked);
    }

    /**
     * What the statement does to the record: link, fill, id, copy, worked or save; other for anything else.
     */
    private static function typeOf(Stmt $statement, string $record): string
    {
        $expression = $statement instanceof Expression ? $statement->expr : null;

        if (
            $expression instanceof MethodCall
            && self::isRecord($expression->var, $record)
            && $expression->name instanceof Identifier
        ) {
            $name = $expression->name->toString();

            return match (true) {
                $name === 'save' => 'save',
                $name === 'fillFromData' => 'fill',
                str_starts_with($name, 'set') && ctype_upper($name[3] ?? '') => 'link',
                default => 'other',
            };
        }

        $isColumn = $expression instanceof Assign
            && $expression->var instanceof PropertyFetch
            && self::isRecord($expression->var->var, $record)
            && $expression->var->name instanceof Identifier;

        if (! $isColumn) {
            return 'other';
        }

        if ($expression->var->name->toString() === 'id') {
            return 'id';
        }

        if (self::isPlain($expression->expr)) {
            return 'copy';
        }

        return 'worked';
    }

    /**
     * Whether the value is the record's variable.
     */
    private static function isRecord(Expr $value, string $record): bool
    {
        return $value instanceof Variable && $value->name === $record;
    }

    /**
     * Whether the statement reads the record anywhere but as the target it sets.
     */
    private static function readsRecord(Stmt $statement, string $record): bool
    {
        $expression = $statement instanceof Expression ? $statement->expr : null;
        $read = $expression instanceof Assign
            ? $expression->expr
            : ($expression instanceof MethodCall ? $expression->args : []);

        return NodeIndex::find(
            $read,
            static fn (Node $node): bool => $node instanceof Variable && $node->name === $record,
        ) !== [];
    }

    /**
     * Whether the value is copied as it is: a variable, a property of one, a constant or a literal.
     */
    private static function isPlain(Expr $value): bool
    {
        return $value instanceof Variable
            || ($value instanceof PropertyFetch && $value->var instanceof Variable)
            || $value instanceof Expr\ConstFetch
            || $value instanceof Expr\ClassConstFetch
            || $value instanceof Node\Scalar;
    }
}
