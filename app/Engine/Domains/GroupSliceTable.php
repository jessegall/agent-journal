<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use App\Engine\Domains\Concerns\JoinsGroupSlices;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * The slices of a list as a table the database reads, which finds the first records of each group by the values they have
 * in some columns.
 */
final readonly class GroupSliceTable
{
    use JoinsGroupSlices;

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
        $slices = array_values(array_filter($this->slices, static fn (GroupSlice $slice): bool => $slice->size > 0));

        if ($slices === []) {
            return [];
        }

        $largestSize = max(array_column($slices, 'size'));

        $numbered = self::joinSlices($query->toBase(), $this->columns, $slices)
            ->select([$query->qualifyColumn('id'), 'list_slices.list_group', 'list_slices.list_size'])
            ->groupLimit($largestSize, 'list_slices.list_group');

        return $numbered->newQuery()
            ->fromSub($numbered, 'numbered')
            ->select(['id', 'list_group'])
            ->whereColumn('laravel_row', '<=', 'list_size')
            ->orderBy('id')
            ->lazy(QueryLimit::RECORD_LIMIT)
            ->pluck('list_group', 'id')
            ->map(static fn (int|string $group): int => (int) $group)
            ->all();
    }

    /**
     * An empty list for the number of each group.
     *
     * @return array<int, list<never>>
     */
    public function emptyGroups(): array
    {
        return array_fill_keys(array_column($this->slices, 'group'), []);
    }
}
