<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use App\Engine\Domains\Exceptions\InvalidSelection;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * Which records of one kind to read, as a chain: each step gives a new chain, so a chain can be kept and gone on from.
 * Every condition holds together with the ones before it.
 *
 * @template TModel of Model
 */
abstract readonly class ResourceFilters
{
    /**
     * @param  list<Closure(ModelQuery<TModel>): mixed>  $conditions
     * @param  bool  $isReversed  whether the order counts from the end, so the records are turned around once they are read
     * @param  bool  $isBounded  whether the chain says itself how much it reads at most
     * @param  Option<list<string>>  $ids  the ids to read, in their order; none when any id will do
     * @param  Option<Closure(ModelQuery<TModel>): mixed>  $order
     */
    final protected function __construct(
        private array $conditions = [],
        private bool $isReversed = false,
        private bool $isBounded = false,
        private Option $ids = new None(),
        private Option $order = new None(),
    ) {}

    /**
     * Keeps only the records with the ids; given again, only those named both times.
     *
     * @param  string|list<string>  ...$ids
     * @return static
     */
    final public function only(string|array ...$ids): static
    {
        $requested = ArgumentReader::idsOf($ids);

        foreach ($this->ids as $before) {
            $requested = array_values(array_intersect($before, $requested));
        }

        return clone ($this, [
            'ids' => new Some($requested),
            'isBounded' => true,
        ]);
    }

    /**
     * Leaves the records with the ids out.
     *
     * @param  string|list<string>  ...$ids
     * @return static
     */
    final public function except(string|array ...$ids): static
    {
        $left = ArgumentReader::idsOf($ids);

        return $this->where(static fn (ModelQuery $query): ModelQuery => $query->whereKeyNot($left));
    }

    /**
     * Reads at most this many records.
     */
    final public function limit(int $most): static
    {
        if ($most < 1) {
            throw InvalidSelection::limitBelowOne();
        }

        return $this->whereBounded(static fn (ModelQuery $query): ModelQuery => $query->limit($most));
    }

    /**
     * Applies the chain to the query of the records.
     *
     * @param  ModelQuery<TModel>  $query
     * @return ModelQuery<TModel>
     */
    final public function applyTo(ModelQuery $query): ModelQuery
    {
        foreach ($this->ids as $ids) {
            $query->whereKey($ids);
        }

        foreach ([...$this->conditions, ...$this->order] as $condition) {
            $condition($query);
        }

        return $query;
    }

    /**
     * The records by their id, in the order of the ids given, or else in their own order.
     *
     * @param  Collection<int, TModel>  $records
     * @return Collection<string, TModel>
     */
    final public function inRequestedOrder(Collection $records): Collection
    {
        $found = $records->toBase()->keyBy(static fn (Model $record): string => $record->getKey());

        foreach ($this->ids as $ids) {
            $positions = array_flip($ids);

            return $found->sortBy(static fn (Model $record): int => $positions[$record->getKey()]);
        }

        if ($this->isReversed) {
            return $found->reverse();
        }

        return $found;
    }

    /**
     * Whether the chain holds an empty list of ids, so there is nothing to read.
     */
    final public function matchesNothing(): bool
    {
        return array_any([...$this->ids], static fn (array $ids): bool => $ids === []);
    }

    /**
     * Refuses a chain that could read every record there is.
     */
    final public function assertBounded(): void
    {
        if (! $this->isBounded) {
            throw InvalidSelection::unbounded();
        }
    }

    /**
     * The chain with one more condition on the query.
     *
     * @param  Closure(ModelQuery<TModel>): mixed  $condition
     * @return static
     */
    final protected function where(Closure $condition): static
    {
        return clone ($this, ['conditions' => [...$this->conditions, $condition]]);
    }

    /**
     * The chain with one more condition that keeps what it reads small.
     *
     * @param  Closure(ModelQuery<TModel>): mixed  $condition
     * @return static
     */
    final protected function whereBounded(Closure $condition): static
    {
        return clone ($this->where($condition), ['isBounded' => true]);
    }

    /**
     * The chain in this order, in place of the one before; one that counts from the end gives its records turned around.
     *
     * @param  Closure(ModelQuery<TModel>): mixed  $order
     * @param  bool  $isReversed
     * @return static
     */
    final protected function inOrder(Closure $order, bool $isReversed = false): static
    {
        return clone ($this, [
            'order' => new Some($order),
            'isReversed' => $isReversed,
        ]);
    }
}
