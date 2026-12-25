<?php

declare(strict_types=1);

namespace App\Engine\Domains\Concerns;

use App\Engine\Domains\GroupSlice;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\JoinClause;

/**
 * Puts the slices of a list beside its records in the database, which reads them as rows from one binding.
 */
trait JoinsGroupSlices
{
    /**
     * The query with the slice of each record beside it, without the records that stand in none.
     *
     * @param  Builder  $query
     * @param  list<literal-string>  $columns  those the values of a slice stand for, in their order
     * @param  list<GroupSlice>  $slices
     * @return Builder
     */
    private static function joinSlices(Builder $query, array $columns, array $slices): Builder
    {
        $rows = self::rowsOf($query, $slices);

        return $query->joinSub($rows, 'list_slices', static function (JoinClause $join) use ($columns): void {
            foreach ($columns as $position => $column) {
                $join->whereRaw("{$column} is not distinct from list_slices.list_values->>?::int", [$position]);
            }
        });
    }

    /**
     * The slices as rows of the database.
     *
     * @param  Builder  $query
     * @param  list<GroupSlice>  $slices
     * @return Builder
     */
    private static function rowsOf(Builder $query, array $slices): Builder
    {
        $source = $query->raw('jsonb_array_elements(?::jsonb) as slice');

        return $query->newQuery()
            ->selectRaw("(slice->>'group')::int as list_group, (slice->>'size')::int as list_size")
            ->selectRaw("slice->'values' as list_values")
            ->from($source)
            ->addBinding(json_encode($slices, JSON_THROW_ON_ERROR), 'from');
    }
}
