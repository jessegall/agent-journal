<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node\ArrayItem;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Identifier;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\Return_;
use Tests\Support\ScanCache\NodeIndex;

/**
 * Finds a model column cast to a date or time, or named for a time (issued_at), that is given a text made from a time,
 * such as
 * $this->issued_at = now()->toIso8601String(), where it is given the time itself.
 */
final class TimeTextReader
{
    /**
     * The calls that turn a time into a text.
     */
    private const array TEXT_CALLS = [
        'toIso8601String',
        'toIso8601ZuluString',
        'toDateTimeString',
        'toDateString',
        'toAtomString',
        'toRfc3339String',
        'toJSON',
        'format',
    ];

    /**
     * The casts that make a column a date or time.
     */
    private const array TIME_CASTS = [
        'datetime',
        'immutable_datetime',
        'date',
        'immutable_date',
        'timestamp',
    ];

    /**
     * Each assignment of a time's text to a time column of the model, with the call that makes the text.
     *
     * @param  Class_  $model
     * @return list<array{Assign, MethodCall}>
     */
    public static function textsIn(Class_ $model): array
    {
        $columns = self::timeColumnsOf($model);
        $found = [];

        foreach (NodeIndex::findInstanceOf($model->stmts, Assign::class) as $assign) {
            $column = $assign->var instanceof PropertyFetch && $assign->var->name instanceof Identifier
                ? $assign->var->name->toString()
                : '';

            $value = $assign->expr;

            $isText = $value instanceof MethodCall && $value->name instanceof Identifier
                && in_array($value->name->toString(), self::TEXT_CALLS, true);

            if ($isText && (isset($columns[$column]) || str_ends_with($column, '_at'))) {
                $found[] = [
                    $assign,
                    $value,
                ];
            }
        }

        return $found;
    }

    /**
     * The columns the model's casts() makes a date or time, as keys.
     *
     * @param  Class_  $model
     * @return array<string, true>
     */
    private static function timeColumnsOf(Class_ $model): array
    {
        $casts = $model->getMethod('casts');
        $only = count($casts->stmts ?? []) === 1 ? $casts->stmts[0] : null;
        $array = $only instanceof Return_ ? $only->expr : null;
        $columns = [];

        foreach ($array instanceof Array_ ? $array->items : [] as $item) {
            $isTime = $item instanceof ArrayItem && $item->key instanceof String_ && $item->value instanceof String_
                && in_array(explode(':', $item->value->value)[0], self::TIME_CASTS, true);

            if ($isTime) {
                $columns[$item->key->value] = true;
            }
        }

        return $columns;
    }
}
