<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query;
use Illuminate\Database\Query\JoinClause;

/**
 * The slices of a list as a table the database reads, which finds the first records of each group by the values they have
 * in some columns.
 */
final readonly class GroupSliceTable
{
    /**
     * @param  list<literal-string>  $columns
     * @param  list<GroupSlice>  $slices
     */
    public function __construct(private array $columns, private array $slices) {}

    /**
     * The number of the group of each record the slices hold, by the id of the record: the first ones of each group in the
     * order of the query.
     *
     * @param  Builder<covariant Model>  $query
     * @return array<string, int>
     */
    public function groupNumbersIn(Builder $query): array
    {
        if ($this->slices === []) {
            return [];
        }

        $largestSize = max(array_column($this->slices, 'size'));

        $numbered = $this->joinTo($query)
            ->select([$query->qualifyColumn('id'), 'list_slices.list_group', 'list_slices.list_size'])
            ->groupLimit($largestSize, 'list_slices.list_group');

        return $numbered->newQuery()
            ->fromSub($numbered, 'numbered')
            ->whereColumn('laravel_row', '<=', 'list_size')
            ->pluck('list_group', 'id')
            ->map(static fn (int|string $group): int => (int) $group)
            ->all();
    }

    /**
     * The query with the slice of each record beside it, without the records that stand in none.
     *
     * @param  Builder<covariant Model>  $query
     * @return Query\Builder
     */
    private function joinTo(Builder $query): Query\Builder
    {
        $base = $query->toBase();

        return $base->joinSub($this->tableFor($base), 'list_slices', function (JoinClause $join): void {
            foreach ($this->columns as $position => $column) {
                $join->whereRaw("{$column} is not distinct from list_slices.list_values->>?::int", [$position]);
            }
        });
    }

    /**
     * The slices as rows of the database, read from one binding.
     */
    private function tableFor(Query\Builder $query): Query\Builder
    {
        $slices = json_encode($this->slices, JSON_THROW_ON_ERROR);
        $source = $query->raw('jsonb_array_elements(?::jsonb) as slice');

        return $query->newQuery()
            ->selectRaw("(slice->>'group')::int as list_group, (slice->>'size')::int as list_size")
            ->selectRaw("slice->'values' as list_values")
            ->from($source)
            ->addBinding($slices, 'from');
    }
}
