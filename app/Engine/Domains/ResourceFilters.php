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
     * @param  bool  $isLoading  whether the chain loads more than the records' own columns
     * @param  Option<list<string>>  $ids  the ids to read, in their order; none when any id will do
     * @param  Option<Closure(ModelQuery<TModel>): mixed>  $order
     * @param  Option<list<string>>  $groupIds  the groups to read separately
     */
    final protected function __construct(
        private array $conditions = [],
        private bool $isReversed = false,
        private bool $isBounded = false,
        private bool $isLoading = false,
        private Option $ids = new None(),
        private Option $order = new None(),
        protected Option $groupIds = new None(),
    ) {}

    /**
     * Every record, in the order its domain gives them.
     */
    final public static function all(): static
    {
        return new static()->inDefaultOrder();
    }

    /**
     * The chain with the records in the order their domain gives them.
     */
    abstract protected function inDefaultOrder(): static;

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
     * The records of the query that fit the chain, by their id, in the order of the chain; refused for a chain that could
     * read every record there is.
     *
     * @param  ModelQuery<TModel>  $query
     * @return Collection<string, TModel>
     */
    final public function recordsOf(ModelQuery $query): Collection
    {
        if ($this->matchesNothing()) {
            return new Collection();
        }

        $this->assertBounded();

        return $this->byIdInOrder($this->applyTo($query)->get()->toBase());
    }

    /**
     * The same records for a format that reads a few columns of each, however many there are: read in parts, so no query
     * gives back more than the journal allows.
     *
     * @param  ModelQuery<TModel>  $query
     * @return Collection<string, TModel>
     */
    final public function everyRecordOf(ModelQuery $query): Collection
    {
        if ($this->matchesNothing()) {
            return new Collection();
        }

        $this->assertBounded();

        return $this->byIdInOrder($this->applyTo($query)->inParts()->collect());
    }

    /**
     * One column of the records of the query that fit the chain, in the order of the chain, without building a record;
     * refused for a chain that loads more or could read every record there is.
     *
     * @param  ModelQuery<TModel>  $query
     * @param  string  $column
     * @return list<string>
     */
    final public function textsOf(ModelQuery $query, string $column): array
    {
        return array_values($this->textsByIdOf($query, $column));
    }

    /**
     * What the records hold in the column of text, by their id and in the order of the chain.
     *
     * @param  ModelQuery<TModel>  $query
     * @param  string  $column
     * @return array<string, string>
     */
    final public function textsByIdOf(ModelQuery $query, string $column): array
    {
        if ($this->matchesNothing()) {
            return [];
        }

        $this->assertBounded();
        $this->assertLoadsNothing();

        $texts = $this->applyTo($query)->valuesByKey($column);

        return $this->inRequestedOrder($texts)->all();
    }

    /**
     * Whether at least one record of the query fits the chain. It stops at the first, so the chain needs no bound.
     *
     * @param  ModelQuery<TModel>  $query
     * @return bool
     */
    final public function matchesAnyOf(ModelQuery $query): bool
    {
        return ! $this->matchesNothing() && $this->applyTo($query)->exists();
    }

    /**
     * The records by their id, in the order of the chain.
     *
     * @param  Collection<int, TModel>  $records
     * @return Collection<string, TModel>
     */
    private function byIdInOrder(Collection $records): Collection
    {
        return $this->inRequestedOrder($records->keyBy(static fn (Model $record): string => $record->getKey()));
    }

    /**
     * What was read of the records by their id, in the order of the ids given, or else in their own order.
     *
     * @template TValue
     *
     * @param  Collection<string, TValue>  $found
     * @return Collection<string, TValue>
     */
    private function inRequestedOrder(Collection $found): Collection
    {
        foreach ($this->ids as $ids) {
            $positions = array_flip($ids);

            return $found->sortBy(static fn (mixed $value, string $id): int => $positions[$id]);
        }

        if ($this->isReversed) {
            return $found->reverse();
        }

        return $found;
    }

    /**
     * Whether the chain holds an empty list of ids, so there is nothing to read.
     */
    private function matchesNothing(): bool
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
     * Refuses a chain that loads more than the records' own columns, where only those are given back.
     */
    final public function assertLoadsNothing(): void
    {
        if ($this->isLoading) {
            throw InvalidSelection::loadsMore();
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
     * The chain that also loads what the records do not hold themselves.
     *
     * @param  Closure(ModelQuery<TModel>): mixed  $load
     * @return static
     */
    final protected function loading(Closure $load): static
    {
        return clone ($this->where($load), ['isLoading' => true]);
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
