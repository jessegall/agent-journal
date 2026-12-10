<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Resolver;

use App\Deprecated\Models\Support\JournalBuilder;
use App\Deprecated\Projects\Exceptions\ModelMissing;
use App\Deprecated\Support\IdList;
use App\Deprecated\Support\Resolver\Contracts\RecordScope;
use App\Deprecated\Support\Resolver\Contracts\RecordsResolver;
use App\Deprecated\Support\Resolver\Contracts\RefusingSourcedScope;
use App\Deprecated\Support\Resolver\Contracts\Resolver;
use App\Deprecated\Support\Resolver\Contracts\Scope;
use App\Deprecated\Support\Resolver\Contracts\ScopeSource;
use App\Deprecated\Support\Resolver\Delegates\CollectionResolver;
use App\Deprecated\Support\Resolver\Delegates\ModelResolverDelegate;
use App\Deprecated\Support\Resolver\Delegates\OneResolver;
use App\Deprecated\Support\Resolver\Delegates\OptionResolver;
use App\Deprecated\Support\Resolver\Delegates\PaginatorResolver;
use App\Deprecated\Support\Resolver\Delegates\QueryCallbackResolver;
use App\Deprecated\Support\Resolver\Enums\ReadLock;
use App\Deprecated\Support\Resolver\Exceptions\EntryValueRefused;
use App\Deprecated\Support\Resolver\Exceptions\RecordSelectionRefused;
use App\Deprecated\Support\Resolver\Exceptions\ScopedModelMissing;
use App\Deprecated\Support\Resolver\Exceptions\ScopeRefused;
use App\Deprecated\Support\Resolver\Scopes\ClosureScope;
use App\Deprecated\Support\Resolver\Scopes\ScopeTargetValidator;
use Closure;
use Exception;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;
use App\Deprecated\Support\Resolver\DelegatingResolver;
use App\Deprecated\Support\Resolver\ModelResolverConfiguration;
use App\Deprecated\Support\Resolver\ResolverNarrowings;
use App\Deprecated\Support\Resolver\RecordPage;
use App\Deprecated\Support\Resolver\ScopedRecordSelection;
use App\Deprecated\Support\Resolver\ResolverContext;

/**
 * The base of every target that resolves a model's records. Each maker gives the target delegating its read to one
 * delegate, which selects the records and names the result: one record, an option, a collection or a page.
 *
 * @template TResult
 * @template TModel of Model
 *
 * @extends DelegatingResolver<TResult>
 *
 * @implements RecordsResolver<TResult>
 *
 * @deprecated
 */
abstract class ModelResolver extends DelegatingResolver implements RecordsResolver, ScopeSource
{
    /**
     * What #[Resolve] names for one record; a missing one is refused.
     *
     * @var class-string<OneResolver>
     */
    public const string ONE = OneResolver::class;

    /**
     * What #[Resolve] names for a record or none.
     *
     * @var class-string<OptionResolver>
     */
    public const string OPTION = OptionResolver::class;

    /**
     * What #[Resolve] names for every record.
     *
     * @var class-string<CollectionResolver>
     */
    public const string COLLECTION = CollectionResolver::class;

    /**
     * What #[Resolve] names for one page of the records.
     *
     * @var class-string<PaginatorResolver>
     */
    public const string PAGINATOR = PaginatorResolver::class;

    /**
     * The Options of the model resolver
     */
    private ModelResolverConfiguration $options;

    /**
     * What a made resolver delegates its read to; a bare target, made only for its scopes, has none.
     *
     * @var Option<ModelResolverDelegate<mixed>>
     */
    private Option $delegate;

    /**
     * @param  list<Scope | class-string<Scope>>  $scopes  the records this target is limited to, each scope one predicate
     */
    final public function __construct(public readonly array $scopes = [])
    {
        $this->options = ModelResolverConfiguration::unlocked();
        $this->delegate = None::create();
    }

    /**
     * This resolver, reading inside the options' scopes and under their lock: what an injected resolver hands the
     * readers its makers make.
     */
    final public function carrying(ModelResolverConfiguration $options): static
    {
        // A narrowed copy reads its own records, never the ones this reader already read.
        return clone ($this->unread(), ['options' => $options]);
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

        $options = $this->options;

        $scopes = [
            ...$options->scopes,
            $valid[0],
        ];

        $context = $options->context->orElse(self::emptyEntry());
        $scoped = new ModelResolverConfiguration($options->lock, $scopes, $context);

        return $this->carrying($scoped);
    }

    /**
     * This reader narrowed by one of its model's narrowings, which the resolver's @method lines name:
     * $this->tasks->ofNumberGroup($command->numberGroupId). An unknown name is refused.
     *
     * @param  list<mixed>  $arguments
     */
    public function __call(string $name, array $arguments): static
    {
        $scope = ResolverNarrowings::scopeOf(static::modelClass(), $name, $arguments);

        return $this->within($scope);
    }

    /**
     * This reader narrowed to the record with the id, which the command names: $this->inbox->byId($command->inboxId).
     */
    final public function byId(string $id): static
    {
        // Ids are kept in lower case; a command may carry one as a caller wrote it.
        $key = strtolower($id);

        $narrowed = $this->within(new ClosureScope(static fn (JournalBuilder $query, string $key) => $query->whereKey($key), $key));

        return $narrowed->readingId($key);
    }

    /**
     * This reader reading one record by its id, so a missing one is refused by the target's own refusal of that id.
     */
    private function readingId(string $id): static
    {
        $delegate = $this->delegate->getOrElse(null);
        $readsOne = $delegate instanceof OneResolver || $delegate instanceof OptionResolver;

        if (! $readsOne) {
            return $this;
        }

        $byId = $delegate::byId($id)->refusingWith(static::missing(...), static::missingInScope(...));

        return clone ($this->unread(), ['delegate' => Some::create($byId)]);
    }

    /**
     * This paged reader reading the given page instead of the one the request asks for.
     */
    final public function onPage(RecordPage $page): static
    {
        $delegate = $this->delegate->getOrElse(null);

        if (! $delegate instanceof PaginatorResolver) {
            return $this;
        }

        return clone ($this->unread(), ['delegate' => Some::create($delegate->onPage($page))]);
    }

    /**
     * This reader narrowed to the records with the ids, which the command names.
     *
     * @param  list<string>  $ids
     */
    final public function byIds(array $ids): static
    {
        $keys = array_map(strtolower(...), $ids);

        return $this->within(new ClosureScope(static fn (JournalBuilder $query, array $keys) => $query->whereKey($keys), $keys));
    }

    /**
     * The target as an attribute injects it: a resolver whose makers carry the attribute's options.
     */
    public static function injected(ModelResolverConfiguration $options): static
    {
        return clone (self::bare(), ['options' => $options]);
    }

    /**
     * This target with no scopes, no lock and no delegate.
     */
    private static function bare(): static
    {
        // @phpstan-ignore return.type (new static() is the calling resolver, whose model the check cannot follow)
        return new static();
    }

    /**
     * This reader reading its records under the lock, for code the container does not build, such as a state:
     * InboxResolver::one($id)->locked().
     */
    public function locked(ReadLock $mode = ReadLock::Update): static
    {
        $lock = Some::create($mode);
        $options = new ModelResolverConfiguration($lock, $this->options->scopes, $this->options->context);

        return $this->carrying($options);
    }

    /**
     * This reader skipping the ids no record has, where a missing record is no fault, such as a list of the records
     * among these ids that still exist: TaskResolver::collection($ids)->ignoringMissing().
     */
    public function ignoringMissing(): static
    {
        $delegate = $this->delegate->map(static fn (ModelResolverDelegate $found) => $found->ignoringMissing());

        return clone ($this, ['delegate' => $delegate]);
    }

    /**
     * This target reading through the delegate: what the bus builds for #[Resolve], and what every maker of
     * a target builds.
     *
     * @param  ModelResolverDelegate<mixed>  $delegate
     */
    public static function delegateTo(ModelResolverDelegate $delegate): static
    {
        $refusing = $delegate->refusingWith(static::missing(...), static::missingInScope(...));

        return clone (self::bare(), ['delegate' => Some::create($refusing)]);
    }

    /**
     * The record of the id; a missing one is refused by name.
     *
     * @return ModelResolver<TModel, TModel>
     */
    public static function one(string $id): self
    {
        return static::delegateTo(OneResolver::byId($id));
    }

    /**
     * The record of the id, or none.
     *
     * @return ModelResolver<Option<TModel>, TModel>
     */
    public static function option(string $id): self
    {
        return static::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every record of the ids, in key order; a missing one is refused by name. Ids come one by one, in lists, or in
     * lists of lists, mixed as the caller holds them.
     *
     * @param  string|string[]  $ids
     * @return ModelResolver<Collection<int, TModel>, TModel>
     */
    public static function collection(string|array ...$ids): self
    {
        return static::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * The first record of the scope; an empty scope is refused by name.
     *
     * @param  (callable(JournalBuilder<TModel>): mixed) | RecordScope<TModel>  $scope
     * @return ModelResolver<TModel, TModel>
     */
    public static function oneInScope(callable|RecordScope $scope): self
    {
        return static::delegateTo(OneResolver::inScope($scope));
    }

    /**
     * The first record of the scope, or none.
     *
     * @param  (callable(JournalBuilder<TModel>): mixed) | RecordScope<TModel>  $scope
     * @return ModelResolver<Option<TModel>, TModel>
     */
    public static function optionalInScope(callable|RecordScope $scope): self
    {
        return static::delegateTo(OptionResolver::inScope($scope));
    }

    /**
     * Every record of the scope, in its order.
     *
     * @param  (callable(JournalBuilder<TModel>): mixed) | RecordScope<TModel>  $scope
     * @return ModelResolver<Collection<int, TModel>, TModel>
     */
    public static function manyInScope(callable|RecordScope $scope): self
    {
        return static::delegateTo(CollectionResolver::inScope($scope));
    }

    /**
     * One page of the records of the ids, the page the request asks for; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return ModelResolver<LengthAwarePaginator<int, TModel>, TModel>
     */
    public static function paginator(string|array ...$ids): self
    {
        return static::delegateTo(PaginatorResolver::byId(...$ids));
    }

    /**
     * One page of the records of the scope, in its order.
     *
     * @param  (callable(JournalBuilder<TModel>): mixed) | RecordScope<TModel>  $scope
     * @return ModelResolver<LengthAwarePaginator<int, TModel>, TModel>
     */
    public static function pageInScope(RecordPage $page, callable|RecordScope $scope): self
    {
        $delegate = PaginatorResolver::inScope($scope);

        return static::delegateTo($delegate->onPage($page));
    }

    /**
     * This target's records picked out by a scope, such as fn (JournalBuilder $query) => $query->byName($name) or a
     * RecordScope; the answer comes from one(), optional(), many() or page(), each after locked() when the read must
     * lock.
     *
     * @param  (callable(JournalBuilder<TModel>): mixed) | RecordScope<TModel>  $scope
     * @return ScopedRecordSelection<TModel>
     */
    public static function withScope(callable|RecordScope $scope): ScopedRecordSelection
    {
        return new ScopedRecordSelection(static::class, $scope);
    }

    /**
     * This target reading with the closure, given the target's query: a hand-written read, such as a count.
     *
     * @param  Closure(JournalBuilder<TModel>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return static::delegateTo(QueryCallbackResolver::from($read));
    }

    /**
     * These records with the relation loaded.
     *
     * @param  string|list<string>  ...$ids
     * @return ScopedRecordSelection<TModel>
     */
    final protected static function amongWith(string $relation, array|string ...$ids): ScopedRecordSelection
    {
        $flatIds = IdList::flatten($ids);

        return self::withScope(static fn (JournalBuilder $query) => $query->whereKey($flatIds)->with($relation));
    }

    /**
     * Which of these ids name a record of the query's model.
     *
     * @param  JournalBuilder<TModel>  $query
     * @param  string|list<string>  ...$ids
     * @return list<string>
     */
    final protected static function readExistingIdsAmong(JournalBuilder $query, array|string ...$ids): array
    {
        $flatIds = IdList::flatten($ids);
        $keyName = $query->getModel()->getKeyName();
        $foundIds = $query->whereKey($flatIds)->pluck($keyName)->all();

        return IdList::flatten($foundIds);
    }

    /**
     * Whether any of the records this resolver reads is there, asked with one EXISTS query that reads none of them; a
     * hand-written read cannot be asked and is refused.
     */
    final public function exists(): bool
    {
        $bare = RecordSelectionRefused::withoutDelegate(static::class);
        $delegate = $this->delegate->getOrThrow($bare);

        if (! $delegate->selectsRecords()) {
            throw RecordSelectionRefused::withoutSelection(static::class);
        }

        $query = $this->restricted(self::targetQuery());

        return $delegate->selectionOf($query)->exists();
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

        if ($this->hasNoSingleRecord($records)) {
            throw EntryValueRefused::notOneSourceRecord(static::class, $records->count());
        }

        return $records->first();
    }

    /**
     * A fresh query of the target's model, which reads through the journal's builder.
     *
     * @return JournalBuilder<TModel>
     */
    private static function targetQuery(): JournalBuilder
    {
        $query = static::modelClass()::query();

        if (! self::isJournalBuilder($query)) {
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
     * The delegate reading this target's query, inside its scopes and under its lock; a bare target has none and is
     * refused.
     *
     * @return Resolver<TResult>
     */
    final protected function delegate(): Resolver
    {
        $bare = RecordSelectionRefused::withoutDelegate(static::class);
        $query = $this->readQuery(self::targetQuery());
        $delegate = $this->delegate->getOrThrow($bare);
        $refusing = $this->refusingScope();

        if ($refusing->isDefined()) {
            $delegate = $delegate->refusingWith($this->missingIn(...), $this->missingIn(...));
        }

        return $delegate->withQuery($query);
    }

    /**
     * The refusal the scope that names one gives for finding no record, in place of the target's own.
     */
    private function missingIn(): Exception
    {
        $scope = $this->refusingScope()->get();
        $context = $this->options->context->get();

        return $scope->missing($context);
    }

    /**
     * The query a made resolver reads: under a lock when an injected locked resolver made it.
     *
     * @param  JournalBuilder<TModel>  $query
     * @return JournalBuilder<TModel>
     */
    final protected function readQuery(JournalBuilder $query): JournalBuilder
    {
        $scoped = $this->restricted($query);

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
     * @return class-string<TModel>
     */
    abstract public static function modelClass(): string;

    /**
     * The failure a read of one record by this id throws when the record is not there.
     */
    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(static::modelClass(), $id);
    }

    /**
     * The failure a read of one record throws when its scope holds none.
     */
    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(static::modelClass());
    }

    /**
     * The query with the scope's filters and order, ordered by key when the scope names no order.
     *
     * @template Q of Model
     *
     * @param  JournalBuilder<Q>  $query
     * @param  callable | RecordScope<*>  $scope
     * @return JournalBuilder<Q>
     */
    final public static function scopedQuery(JournalBuilder $query, callable|RecordScope $scope): JournalBuilder
    {
        ScopedRecordSelection::apply($query, $scope);

        if (self::hasNoOrdering($query)) {
            $query->orderBy($query->getModel()->getQualifiedKeyName());
        }

        return $query;
    }

    /**
     * @return Collection<int, Model>
     */
    private static function recordsIn(mixed $resolved): Collection
    {
        if (self::isOption($resolved)) {
            return new Collection(iterator_to_array($resolved, false));
        }

        if (self::isLengthAwarePaginator($resolved)) {
            return new Collection($resolved->items());
        }

        if (self::isCollection($resolved)) {
            return $resolved;
        }

        return new Collection([$resolved]);
    }

    /**
     * The scope that names the refusal for finding no record, when one of them names one.
     *
     * @return Option<RefusingSourcedScope>
     */
    private function refusingScope(): Option
    {
        foreach ($this->options->scopes as $scope) {
            if ($this->isRefusingScope($scope)) {
                return Some::create($scope);
            }
        }

        return None::create();
    }

    /**
     * The entry of a read made by id, outside any running entry: it gives its narrowings' scopes no value.
     *
     * @return Option<ResolverContext>
     */
    private static function emptyEntry(): Option
    {
        $context = ResolverContext::of([]);

        return Some::create($context);
    }

    /**
     * Narrows the query to the records every scope keeps, in the running entry.
     *
     * @template Q of JournalBuilder<*>
     *
     * @param  Q  $query
     * @return Q
     */
    private function restricted(JournalBuilder $query): JournalBuilder
    {
        foreach ($this->options->scopes as $scope) {
            $scope->restrict($query, $this->options->context->get());
        }

        return $query;
    }

    /** @phpstan-assert-if-true JournalBuilder<TModel> $query */
    private static function isJournalBuilder(mixed $query): bool
    {
        return $query instanceof JournalBuilder;
    }

    /** @phpstan-assert-if-true Option<*> $resolved */
    private static function isOption(mixed $resolved): bool
    {
        return $resolved instanceof Option;
    }

    /** @phpstan-assert-if-true LengthAwarePaginator<*, *> $resolved */
    private static function isLengthAwarePaginator(mixed $resolved): bool
    {
        return $resolved instanceof LengthAwarePaginator;
    }

    /** @phpstan-assert-if-true Collection<int, Model> $resolved */
    private static function isCollection(mixed $resolved): bool
    {
        return $resolved instanceof Collection;
    }

    /** @param  \Illuminate\Database\Eloquent\Collection<*, *>  $records */
    private function hasNoSingleRecord(\Illuminate\Database\Eloquent\Collection $records): bool
    {
        return $records->count() !== 1;
    }

    /** @param  \App\Models\Support\JournalBuilder<*>  $query */
    private static function hasNoOrdering(JournalBuilder $query): bool
    {
        return $query->getQuery()->orders === null || $query->getQuery()->orders === [];
    }

    /** @phpstan-assert-if-true RefusingSourcedScope $scope */
    private function isRefusingScope(Scope $scope): bool
    {
        return $scope instanceof RefusingSourcedScope;
    }
}
