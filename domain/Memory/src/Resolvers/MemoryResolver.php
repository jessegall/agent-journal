<?php

declare(strict_types=1);

namespace Domain\Memory\Resolvers;

use App\Actors\ActorReference;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Domain\Memory\Models\Memory;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The Memory records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, Memory>
 *
 * @method MemoryResolver one(string $id)
 * @method MemoryResolver option(string $id)
 * @method MemoryResolver collection(string ...$ids)
 * @method MemoryResolver paginator(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection owned()
 * @method MemoryResolver textsFor(ActorReference $owner)
 * @method MemoryResolver hasAnyFor(ActorReference $owner)
 * @method ScopedRecordSelection ownedPage(ActorReference $owner, int $page, int $size)
 * @method MemoryResolver countOwned(ActorReference $owner)
 * @method ScopedRecordSelection ownedWithId(ActorReference $owner, string $id)
 */
class MemoryResolver extends ModelResolver
{
    /**
     * @return class-string<Memory>
     */
    public static function modelClass(): string
    {
        return Memory::class;
    }

    /**
     * The calling actor's memories, locked for a change to each.
     *
     * @return ScopedRecordSelection<Memory>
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
     * @return ScopedRecordSelection<Memory>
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
     * @return ScopedRecordSelection<Memory>
     */
    protected static function scopeOwnedWithId(ActorReference $owner, string $id): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ownedBy($owner)->whereKey($id));
    }
}
