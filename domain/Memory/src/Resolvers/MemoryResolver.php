<?php

declare(strict_types=1);

namespace Domain\Memory\Resolvers;

use App\Actors\ActorReference;
use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\CollectionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\OptionResolver;
use App\Support\Resolver\PaginatorResolver;
use App\Support\Resolver\RecordResolver;
use App\Support\Resolver\ScopedRecords;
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
 * @implements ResolvesRecordsContract<Memory>
 *
 * @method static ScopedRecords<Memory, MemoryResolver<Memory> & RecordResolver<Memory>, MemoryResolver<Option<Memory>> & OptionResolver<Memory>, MemoryResolver<Collection<int, Memory>> & CollectionResolver<Memory>, MemoryResolver<LengthAwarePaginator<int, Memory>> & PaginatorResolver<Memory>> ownedForUpdate()
 * @method static ScopedRecords<Memory, MemoryResolver<Memory> & RecordResolver<Memory>, MemoryResolver<Option<Memory>> & OptionResolver<Memory>, MemoryResolver<Collection<int, Memory>> & CollectionResolver<Memory>, MemoryResolver<LengthAwarePaginator<int, Memory>> & PaginatorResolver<Memory>> ownedPage(ActorReference $owner, int $page, int $size)
 * @method static ScopedRecords<Memory, MemoryResolver<Memory> & RecordResolver<Memory>, MemoryResolver<Option<Memory>> & OptionResolver<Memory>, MemoryResolver<Collection<int, Memory>> & CollectionResolver<Memory>, MemoryResolver<LengthAwarePaginator<int, Memory>> & PaginatorResolver<Memory>> ownedWithId(ActorReference $owner, string $id)
 */
class MemoryResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use MemoryResolverMakers<T>
     */
    use MemoryResolverMakers;

    /**
     * The calling actor's memories, locked for a change to each.
     *
     * @return ScopedRecords<Memory, MemoryResolver<Memory> & RecordResolver<Memory>, MemoryResolver<Option<Memory>> & OptionResolver<Memory>, MemoryResolver<Collection<int, Memory>> & CollectionResolver<Memory>, MemoryResolver<LengthAwarePaginator<int, Memory>> & PaginatorResolver<Memory>>
     */
    protected static function scopeOwnedForUpdate(): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query);
    }

    /**
     * The texts of the actor's memories, heaviest first, then by id.
     *
     * @return MemoryResolver<list<string>>
     */
    public static function textsOf(ActorReference $owner): self
    {
        return new self(static fn (JournalBuilder $query) => self::readTextsOf($query, $owner));
    }

    /**
     * @param  JournalBuilder<Memory>  $query
     * @return list<string>
     */
    private static function readTextsOf(JournalBuilder $query, ActorReference $owner): array
    {
        return array_values($query->ownedBy($owner)->byWeightDescendingThenId()->pluck('text')->all());
    }

    /**
     * Whether the actor keeps any memory.
     *
     * @return MemoryResolver<bool>
     */
    public static function hasAnyOf(ActorReference $owner): self
    {
        return new self(static fn (JournalBuilder $query) => self::readHasAnyOf($query, $owner));
    }

    /**
     * @param  JournalBuilder<Memory>  $query
     */
    private static function readHasAnyOf(JournalBuilder $query, ActorReference $owner): bool
    {
        return $query->ownedBy($owner)->exists();
    }

    /**
     * One page of the owner's memories, heaviest first.
     *
     * @return ScopedRecords<Memory, MemoryResolver<Memory> & RecordResolver<Memory>, MemoryResolver<Option<Memory>> & OptionResolver<Memory>, MemoryResolver<Collection<int, Memory>> & CollectionResolver<Memory>, MemoryResolver<LengthAwarePaginator<int, Memory>> & PaginatorResolver<Memory>>
     */
    protected static function scopeOwnedPage(ActorReference $owner, int $page, int $size): ScopedRecords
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
    public static function countOwned(ActorReference $owner): self
    {
        return new self(static fn (JournalBuilder $query) => self::readCountOwned($query, $owner));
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
     * @return ScopedRecords<Memory, MemoryResolver<Memory> & RecordResolver<Memory>, MemoryResolver<Option<Memory>> & OptionResolver<Memory>, MemoryResolver<Collection<int, Memory>> & CollectionResolver<Memory>, MemoryResolver<LengthAwarePaginator<int, Memory>> & PaginatorResolver<Memory>>
     */
    protected static function scopeOwnedWithId(ActorReference $owner, string $id): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ownedBy($owner)->whereKey($id));
    }
}
