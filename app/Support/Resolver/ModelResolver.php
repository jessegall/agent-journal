<?php

declare(strict_types=1);

namespace App\Support\Resolver;

use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\Contracts\RecordScope;
use App\Support\Resolver\Contracts\RecordsResolver;
use App\Support\Resolver\Contracts\Resolver;
use App\Support\Resolver\Contracts\Scope;
use App\Support\Resolver\Contracts\ScopeSource;
use App\Support\Resolver\Enums\ReadLock;
use App\Support\Resolver\Exceptions\EntryValueRefused;
use App\Support\Resolver\Exceptions\RecordSelectionRefused;
use App\Support\Resolver\Exceptions\ScopeRefused;
use App\Support\Resolver\Scopes\ScopeTargetValidator;
use Closure;
use Exception;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * The base of every target that resolves a model's records: a target's methods each give an anonymous subclass that
 * implements one result shape and reads through the target's delegate.
 *
 * @template T
 *
 * @extends DelegatingResolver<T>
 *
 * @implements RecordsResolver<T>
 */
abstract class ModelResolver extends DelegatingResolver implements RecordsResolver, ScopeSource
{
    private ReadRestriction $options;

    /**
     * How a made resolver reads its records from the target's query; a bare target, made only for its scopes, has none.
     */
    private Closure $read;

    /**
     * The records a made resolver reads, as a narrowed query with no result taken: known for a reader made from a scope
     * or from ids, and none for one made from a hand-written read.
     *
     * @var Option<Closure>
     */
    private Option $selection;

    /**
     * @param  list<Scope | class-string<Scope>>  $scopes  the records this target is limited to, each scope one predicate
     */
    final public function __construct(public readonly array $scopes = [])
    {
        $this->options = ReadRestriction::unlocked();
        $this->selection = None::create();
    }

    /**
     * A maker called by its name: the target's scope<Name> method, such as usable() for scopeUsable().
     *
     * @param  list<mixed>  $arguments
     */
    public static function __callStatic(string $scopeName, array $arguments): mixed
    {
        $method = 'scope'.ucfirst($scopeName);

        return static::$method(...$arguments);
    }

    /**
     * A maker called on an injected resolver: the same maker, with the records read as its attribute asks.
     *
     * @param  list<mixed>  $arguments
     */
    public function __call(string $scopeName, array $arguments): mixed
    {
        $made = static::__callStatic($scopeName, $arguments);

        if ($made instanceof ScopedRecordSelection) {
            return $made->withOptions($this->options);
        }

        if ($made instanceof self) {
            return $made->carrying($this->options);
        }

        return $made;
    }

    /**
     * This resolver, reading inside the options' scopes and under their lock: what an injected resolver hands the
     * readers its makers make.
     */
    final public function carrying(ReadRestriction $options): static
    {
        return clone ($this, ['options' => $options]);
    }

    /**
     * This reader narrowed to the records the scope also keeps, in the same shape and under the same lock: what a
     * target's own narrowing, such as removed(), is made of.
     *
     * @throws ScopeRefused when the target's model does not declare the scope's predicate
     */
    final protected function within(Scope $scope): static
    {
        $valid = new ScopeTargetValidator(static::class)->validate([$scope]);

        return $this->carrying($this->options->withScope($valid[0]));
    }

    /**
     * The target as an attribute injects it: a resolver whose makers carry the attribute's options.
     */
    public static function injected(ReadRestriction $options): static
    {
        return clone (new static(), ['options' => $options]);
    }

    /**
     * The target as #[Locked] injects it, for code the container does not build, such as a state: its makers read
     * under a lock.
     */
    public static function locking(): static
    {
        $options = ReadRestriction::lockedAs(ReadLock::Update);

        return static::injected($options);
    }

    /**
     * This resolver, reading its records with the closure, given the target's query; a resolver is made bare, then
     * given its read.
     */
    final protected function withRead(Closure $read): static
    {
        return clone ($this, ['read' => $read]);
    }

    /**
     * This resolver, knowing the records it reads as the narrowed query the closure gives, so it can ask whether there
     * are any without reading them.
     *
     * @param  Closure  $select  given the target's query, narrows it to the records read
     */
    final protected function selecting(Closure $select): static
    {
        return clone ($this, ['selection' => Some::create($select)]);
    }

    /**
     * Whether any of the records this resolver reads is there, asked with one EXISTS query that reads none of them; a
     * reader made from a hand-written read cannot be asked and is refused.
     */
    final public function exists(): bool
    {
        $refusal = RecordSelectionRefused::withoutSelection(static::class);
        $select = $this->selection->getOrThrow($refusal);
        $query = $this->options->restrict(self::targetQuery(), static::class);

        return $select($query)->exists();
    }

    /**
     * The one record this target's scopes keep in the running entry, for a scope that takes its value from it; none or
     * several are refused, so a source never stands for a set by accident.
     *
     * @throws EntryValueRefused
     */
    final public function recordIn(ResolverContext $context): Model
    {
        $query = self::targetQuery();
        self::restrictTo($query, $this->scopes, $context);
        $records = $query->limit(2)->get();

        if ($records->count() !== 1) {
            throw EntryValueRefused::notOneSourceRecord(static::class, $records->count());
        }

        return $records->first();
    }

    /**
     * A fresh query of the target's model, which reads through the journal's builder.
     *
     * @return JournalBuilder<Model>
     */
    private static function targetQuery(): JournalBuilder
    {
        $query = static::modelClass()::query();

        if (! $query instanceof JournalBuilder) {
            throw RecordSelectionRefused::outsideJournalBuilder(static::modelClass());
        }

        return $query;
    }

    /**
     * Narrows the query to the records every scope keeps, each checked against this target first.
     *
     * @param  JournalBuilder<*>  $query
     * @param  list<Scope | class-string<Scope>>  $scopes
     */
    final protected static function restrictTo(JournalBuilder $query, array $scopes, ResolverContext $context): void
    {
        foreach (new ScopeTargetValidator(static::class)->validate($scopes) as $scope) {
            $scope->restrict($query, $context);
        }
    }

    /**
     * The narrowed query of the records a scope picks out, for a reader made from that scope.
     *
     * @param  callable | RecordScope<*>  $scope
     */
    final protected static function scopeSelection(callable|RecordScope $scope): Closure
    {
        return static fn (JournalBuilder $query): JournalBuilder => self::scopedQuery($query, $scope);
    }

    /**
     * The narrowed query of the records with these ids, for a reader made from them.
     *
     * @param  list<string>  $ids
     */
    final protected static function idSelection(array $ids): Closure
    {
        $keys = array_map(strtolower(...), $ids);

        return static fn (JournalBuilder $query): JournalBuilder => $query->whereKey($keys);
    }

    /**
     * The records the read takes from the query; a bare target has no read and is refused.
     *
     * @param  JournalBuilder<*>  $query
     */
    final protected function readFrom(JournalBuilder $query): mixed
    {
        if (! isset($this->read)) {
            throw RecordSelectionRefused::withoutShape(static::class);
        }

        return ($this->read)($query);
    }

    /**
     * The query a made resolver reads: under a lock when an injected locked resolver made it.
     *
     * @template M of Model
     *
     * @param  JournalBuilder<M>  $query
     * @return JournalBuilder<M>
     */
    final protected function readQuery(JournalBuilder $query): JournalBuilder
    {
        $scoped = $this->options->restrict($query, static::class);

        if ($this->options->lock->isEmpty()) {
            return $scoped;
        }

        return $scoped->locked($this->options->lock->get());
    }

    final public function holds(string $id): bool
    {
        $records = self::recordsIn($this->resolve());

        return $records->contains(static fn (Model $record): bool => (string) $record->getKey() === $id);
    }

    /**
     * @return class-string<Model>
     */
    abstract public static function modelClass(): string;

    /**
     * The failure a read of one record by this id throws when the record is not there.
     */
    abstract protected static function missing(string $id): Exception;

    /**
     * The failure a read of one record throws when its scope holds none.
     */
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
     * @return ModelResolver<LengthAwarePaginator<int, Model>>&PaginatorResolver<Model>
     */
    abstract protected static function makePaginator(Closure $read): ModelResolver&PaginatorResolver;

    /**
     * The ids a read plucked, as strings in their order.
     *
     * @param  array<mixed>  $ids
     * @return list<string>
     */
    final protected static function idsOf(array $ids): array
    {
        return array_values(array_map(strval(...), $ids));
    }

    /**
     * The query with the scope's filters and order, ordered by key when the scope names no order.
     *
     * @template M of Model
     *
     * @param  JournalBuilder<M>  $query
     * @param  callable | RecordScope<*>  $scope
     * @return JournalBuilder<M>
     */
    final protected static function scopedQuery(JournalBuilder $query, callable|RecordScope $scope): JournalBuilder
    {
        ScopedRecordSelection::apply($query, $scope);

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
