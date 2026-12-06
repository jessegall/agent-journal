<?php

declare(strict_types=1);

namespace Domain\Memory\Resolvers;

use App\Actors\ActorReference;
use App\Resolvers\Contracts\SubjectResolver;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Domain\Memory\Models\Memory;
use Domain\Memory\Resolvers\Generated\MemoryResolverMakers;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The Memory records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in MemoryResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements SubjectResolver<Memory>
 *
 * @method static MemoryResolver<Memory> & RecordResolver<Memory> oneById(string $id)
 * @method static MemoryResolver<Option<Memory>> & OptionResolver<Memory> optionalById(string $id)
 * @method static MemoryResolver<Collection<int, Memory>> & CollectionResolver<Memory> manyById(string ...$ids)
 * @method static MemoryResolver<LengthAwarePaginator<int, Memory>> & PaginatorResolver<Memory> pageById(RecordPage $page, string ...$ids)
 * @method static ScopedRecordSelection<Memory, MemoryResolver<Memory> & RecordResolver<Memory>, MemoryResolver<Option<Memory>> & OptionResolver<Memory>, MemoryResolver<Collection<int, Memory>> & CollectionResolver<Memory>, MemoryResolver<LengthAwarePaginator<int, Memory>> & PaginatorResolver<Memory>> owned()
 * @method static MemoryResolver<list<string>> textsFor(ActorReference $owner)
 * @method static MemoryResolver<bool> hasAnyFor(ActorReference $owner)
 * @method static ScopedRecordSelection<Memory, MemoryResolver<Memory> & RecordResolver<Memory>, MemoryResolver<Option<Memory>> & OptionResolver<Memory>, MemoryResolver<Collection<int, Memory>> & CollectionResolver<Memory>, MemoryResolver<LengthAwarePaginator<int, Memory>> & PaginatorResolver<Memory>> ownedPage(ActorReference $owner, int $page, int $size)
 * @method static MemoryResolver<int> countOwned(ActorReference $owner)
 * @method static ScopedRecordSelection<Memory, MemoryResolver<Memory> & RecordResolver<Memory>, MemoryResolver<Option<Memory>> & OptionResolver<Memory>, MemoryResolver<Collection<int, Memory>> & CollectionResolver<Memory>, MemoryResolver<LengthAwarePaginator<int, Memory>> & PaginatorResolver<Memory>> ownedWithId(ActorReference $owner, string $id)
 */
class MemoryResolver extends ModelResolver implements SubjectResolver
{
    /**
     * @use MemoryResolverMakers<T>
     */
    use MemoryResolverMakers;

    /**
     * The calling actor's memories, locked for a change to each.
     *
     * @return ScopedRecordSelection<Memory, MemoryResolver<Memory> & RecordResolver<Memory>, MemoryResolver<Option<Memory>> & OptionResolver<Memory>, MemoryResolver<Collection<int, Memory>> & CollectionResolver<Memory>, MemoryResolver<LengthAwarePaginator<int, Memory>> & PaginatorResolver<Memory>>
     */
    protected static function scopeOwned(): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query);
    }

    /**
     * The texts of the actor's memories, heaviest first, then by id.
     *
     * @return MemoryResolver<list<string>>
     */
    protected static function scopeTextsFor(ActorReference $owner): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readTextsFor($query, $owner));
    }

    /**
     * @param  JournalBuilder<Memory>  $query
     * @return list<string>
     */
    private static function readTextsFor(JournalBuilder $query, ActorReference $owner): array
    {
        return array_values($query->ownedBy($owner)->byWeightDescendingThenId()->pluck('text')->all());
    }

    /**
     * Whether the actor keeps any memory.
     *
     * @return MemoryResolver<bool>
     */
    protected static function scopeHasAnyFor(ActorReference $owner): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readHasAnyFor($query, $owner));
    }

    /**
     * @param  JournalBuilder<Memory>  $query
     */
    private static function readHasAnyFor(JournalBuilder $query, ActorReference $owner): bool
    {
        return $query->ownedBy($owner)->exists();
    }

    /**
     * One page of the owner's memories, heaviest first.
     *
     * @return ScopedRecordSelection<Memory, MemoryResolver<Memory> & RecordResolver<Memory>, MemoryResolver<Option<Memory>> & OptionResolver<Memory>, MemoryResolver<Collection<int, Memory>> & CollectionResolver<Memory>, MemoryResolver<LengthAwarePaginator<int, Memory>> & PaginatorResolver<Memory>>
     */
    protected static function scopeOwnedPage(ActorReference $owner, int $page, int $size): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->ownedBy($owner)
            ->orderByDesc('weight')
            ->orderBy('id')
            ->forPage($page, $size));
    }

    /**
     * How many memories the owner keeps.
     *
     * @return MemoryResolver<int>
     */
    protected static function scopeCountOwned(ActorReference $owner): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readCountOwned($query, $owner));
    }

    /**
     * @param  JournalBuilder<Memory>  $query
     */
    private static function readCountOwned(JournalBuilder $query, ActorReference $owner): int
    {
        return $query->ownedBy($owner)->count();
    }

    /**
     * The owner's memory with this id.
     *
     * @return ScopedRecordSelection<Memory, MemoryResolver<Memory> & RecordResolver<Memory>, MemoryResolver<Option<Memory>> & OptionResolver<Memory>, MemoryResolver<Collection<int, Memory>> & CollectionResolver<Memory>, MemoryResolver<LengthAwarePaginator<int, Memory>> & PaginatorResolver<Memory>>
     */
    protected static function scopeOwnedWithId(ActorReference $owner, string $id): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ownedBy($owner)->whereKey($id));
    }
}
