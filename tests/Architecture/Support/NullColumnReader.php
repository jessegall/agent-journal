<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node\ArrayItem;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\Expression;
use PhpParser\Node\Stmt\Return_;
use Tests\Support\ScanCache\NodeIndex;

/**
 * Finds null written to a model's Option column, $this->folder = null, where the column empties itself with clear().
 */
final class NullColumnReader
{
    /**
     * The short names of the classes whose cast makes a column hold an Option.
     */
    private const array OPTION_CASTS = [
        'Option',
        'OptionCast',
        'ClearableOption',
    ];

    /**
     * Each statement of the model that writes null to one of its Option columns, with the column's fetch.
     *
     * @param  Class_  $model
     * @return list<array{Expression, PropertyFetch}>
     */
    public static function writesIn(Class_ $model): array
    {
        $columns = self::optionColumnsOf($model);
        $found = [];

        foreach (NodeIndex::findInstanceOf($model->stmts, Expression::class) as $statement) {
            $assign = $statement->expr;

            $isNullWrite = $assign instanceof Assign && $assign->var instanceof PropertyFetch && $assign->var->name instanceof Identifier
                && $assign->expr instanceof ConstFetch && $assign->expr->name->toLowerString() === 'null';

            if ($isNullWrite && isset($columns[$assign->var->name->toString()])) {
                $found[] = [
                    $statement,
                    $assign->var,
                ];
            }
        }

        return $found;
    }

    /**
     * The columns the model's casts() makes hold an Option, as keys.
     *
     * @param  Class_  $model
     * @return array<string, true>
     */
    private static function optionColumnsOf(Class_ $model): array
    {
        $casts = $model->getMethod('casts');
        $only = count($casts->stmts ?? []) === 1 ? $casts->stmts[0] : null;
        $array = $only instanceof Return_ ? $only->expr : null;
        $columns = [];

        foreach ($array instanceof Array_ ? $array->items : [] as $item) {
            if ($item instanceof ArrayItem && $item->key instanceof String_ && self::isOptionCast($item->value)) {
                $columns[$item->key->value] = true;
            }
        }

        return $columns;
    }

    /**
     * Whether the cast makes the column hold an Option: Option::class, OptionCast::class or Option::asCast(...).
     */
    private static function isOptionCast(mixed $cast): bool
    {
        $class = match (true) {
            $cast instanceof ClassConstFetch => $cast->class,
            $cast instanceof StaticCall => $cast->class,
            default => null,
        };

        return $class instanceof Name && in_array($class->getLast(), self::OPTION_CASTS, true);
    }
}
