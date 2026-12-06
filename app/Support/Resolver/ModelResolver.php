<?php

declare(strict_types=1);

namespace App\Support\Resolver;

use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Exceptions\RecordSelectionRefused;
use Closure;
use Exception;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The base of every subject that resolves a model's records: a subject's makers each give an anonymous subclass that
 * implements one result shape and reads through the subject's delegate.
 *
 * @template T
 *
 * @extends AbstractResolver<T>
 */
abstract class ModelResolver extends AbstractResolver
{
    /**
     * Whether a record with this key is among what the resolver resolves.
     */
    final public function holds(string $id): bool
    {
        $records = self::recordsIn($this->resolve());

        return $records->contains(static fn (Model $record): bool => (string) $record->getKey() === $id);
    }

    /**
     * @return T
     */
    final protected function resolveValue(): mixed
    {
        return $this->delegate()->resolve();
    }

    /**
     * @return Resolver<T>
     */
    abstract protected function delegate(): Resolver;

    /**
     * @return class-string<Model>
     */
    abstract public static function modelClass(): string;

    abstract protected static function missing(string $id): Exception;

    abstract protected static function missingInScope(): Exception;

    /**
     * @param  Closure(JournalBuilder<Model>): Model  $read
     * @return ModelResolver<Model>&RecordResolver<Model>
     */
    abstract protected static function makeRecord(Closure $read): ModelResolver&RecordResolver;

    /**
     * @param  Closure(JournalBuilder<Model>): Option<Model>  $read
     * @return ModelResolver<Option<Model>>&OptionResolver<Model>
     */
    abstract protected static function makeOption(Closure $read): ModelResolver&OptionResolver;

    /**
     * @param  Closure(JournalBuilder<Model>): Collection<int, Model>  $read
     * @return ModelResolver<Collection<int, Model>>&CollectionResolver<Model>
     */
    abstract protected static function makeCollection(Closure $read): ModelResolver&CollectionResolver;

    /**
     * @param  Closure(JournalBuilder<Model>): LengthAwarePaginator<int, Model>  $read
     * @return ModelResolver<LengthAwarePaginator<int, Model>>&PaginationResolver<Model>
     */
    abstract protected static function makePagination(Closure $read): ModelResolver&PaginationResolver;

    /**
     * Refuses a scope the subject's model does not name in its ScopedBy.
     *
     * @param  RecordScope<*>  $scope
     *
     * @throws RecordSelectionRefused
     */
    final protected static function assertScopeAccepted(RecordScope $scope): void
    {
        $model = static::modelClass();

        if (! ScopedBy::accepts($model, $scope::class)) {
            throw RecordSelectionRefused::scopeNotAccepted($model, $scope::class);
        }
    }

    /**
     * The query with the scope's filters and order, ordered by key when the scope names no order.
     *
     * @template M of Model
     *
     * @param  JournalBuilder<M>  $query
     * @param  RecordScope<*>  $scope
     * @return JournalBuilder<M>
     */
    final protected static function scopedQuery(JournalBuilder $query, RecordScope $scope): JournalBuilder
    {
        $scope->apply($query);

        if ($query->getQuery()->orders === null || $query->getQuery()->orders === []) {
            $query->orderBy($query->getModel()->getQualifiedKeyName());
        }

        return $query;
    }

    /**
     * Every record of the ids, in key order, read at once; a missing one is refused by name.
     *
     * @template M of Model
     *
     * @param  JournalBuilder<M>  $query
     * @param  list<string>  $ids
     * @return Collection<int, M>
     */
    final protected static function requireAll(JournalBuilder $query, array $ids): Collection
    {
        $requested = array_values(array_unique($ids));

        if ($requested === []) {
            return new Collection();
        }

        $key = $query->getModel()->getQualifiedKeyName();
        $found = $query->whereKey($requested)->reorder($key)->get()->keyBy(self::keyOf(...));

        foreach ($requested as $id) {
            if (! $found->has($id)) {
                throw static::missing($id);
            }
        }

        return $found->values()->toBase();
    }

    private static function keyOf(Model $record): string
    {
        return (string) $record->getKey();
    }

    /**
     * @return Collection<int, Model>
     */
    private static function recordsIn(mixed $resolved): Collection
    {
        if ($resolved instanceof Option) {
            return new Collection(iterator_to_array($resolved, false));
        }

        if ($resolved instanceof LengthAwarePaginator) {
            return new Collection($resolved->items());
        }

        if ($resolved instanceof Collection) {
            return $resolved;
        }

        return new Collection([$resolved]);
    }
}
