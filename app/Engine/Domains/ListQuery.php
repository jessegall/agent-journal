<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use App\Engine\Domains\Concerns\MatchesWords;
use App\Engine\Domains\Contracts\ListSource;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Attributes\ListedByOwner;
use App\Engine\Records\Contracts\ReloadSignalReader;
use App\Engine\Reflection\Reflector;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;
use Override;

/**
 * The records of the page's own domain as a query, which the page narrows and pages.
 *
 * @template TModel of Model
 *
 * @implements ListSource<TModel>
 */
final readonly class ListQuery implements ListSource
{
    /**
     * @param  Builder<TModel>  $query
     */
    public function __construct(private Builder $query) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function paginate(int $size, callable $filter): LengthAwarePaginator
    {
        return $this->narrowedBy($filter)->paginate($size);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function count(callable $filter): Option
    {
        $count = $this->narrowedBy($filter)->count();

        return new Some($count);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function ownerColumn(): Option
    {
        return Reflector::of($this->query->getModel()::class)
            ->findAttribute(ListedByOwner::class)
            ->map(static fn (ListedByOwner $listed): string => $listed->column);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function tallies(array $columns, callable $filter): array
    {
        return $this->narrowedBy($filter)
            ->reorder()
            ->toBase()
            ->select($columns)
            ->selectRaw('count(*) as total, max(id) as newest_id')
            ->groupBy($columns)
            ->get()
            ->map(static fn (object $row): RecordTally => self::tallyOf($columns, get_object_vars($row)))
            ->values()
            ->all();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function firstOfEach(GroupSliceTable $slices, callable $filter): array
    {
        $groupById = $slices->groupNumbersIn($this->narrowedBy($filter));
        $first = [];

        foreach ((clone $this->query)->whereKey(array_keys($groupById))->get() as $record) {
            $first[$groupById[$record->getKey()]][] = $record;
        }

        return $first;
    }

    /**
     * The count in a row of the database.
     *
     * @param  list<string>  $columns
     * @param  array<string, mixed>  $row
     * @return RecordTally
     */
    private static function tallyOf(array $columns, array $row): RecordTally
    {
        $values = array_map(static fn (string $column): string|null => $row[$column], $columns);

        return new RecordTally($values, (int) $row['total'], $row['newest_id']);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function reloadSignals(ReloadSignalReader $signals): array
    {
        return $signals->signalsOf($this->query->getModel()::class);
    }

    /**
     * Whether the query's model finds its rows by words.
     */
    #[Override]
    public function isSearchable(): bool
    {
        return Reflector::of($this->query->getModel()::class)->uses(MatchesWords::class);
    }

    /**
     * A copy of the query with the filter applied.
     *
     * @param  callable(Builder<covariant Model>): void  $filter
     * @return Builder<TModel>
     */
    private function narrowedBy(callable $filter): Builder
    {
        $query = clone $this->query;

        $filter($query);

        return $query;
    }
}
