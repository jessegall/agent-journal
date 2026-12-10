<?php

declare(strict_types=1);

namespace Domain\Memory\Resolvers;

use App\Records\Exceptions\RecordUnavailable;
use App\Support\Resolver\ModelResolver;
use Domain\Memory\Models\Memory;
use Domain\Memory\Resolvers\Concerns\MemoryResolverIdeSupport;
use Domain\Memory\Resolvers\Scopes\MemoryResolverScopes;
use Exception;
use PhpOption\Option;
use Illuminate\Support\Collection;
use App\Support\Resolver\Enums\ReadLock;
use App\Actors\ActorReference;
use Carbon\CarbonImmutable;

/**
 * The Memory records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, Memory>
 *
 * Written by php tools/refactor resolver-methods:
 * @method static MemoryResolver<Memory> one(string $id)
 * @method static MemoryResolver<Option<Memory>> option(string $id)
 * @method static MemoryResolver<Collection<int, Memory>> collection(string|iterable ...$ids)
 * @method MemoryResolver<T> byId(string $id)
 * @method MemoryResolver<T> byIds(list<string> $ids)
 * @method MemoryResolver<T> locked(ReadLock $mode = ReadLock::Update)
 * @method MemoryResolver<T> ignoringMissing()
 * @method MemoryResolver<T> byWeightDescendingThenId()
 * @method MemoryResolver<T> acrossActors()
 * @method MemoryResolver<T> ownedBy(ActorReference $actor)
 * @method MemoryResolver<T> byActor(ActorReference $actor)
 * @method MemoryResolver<T> acrossOwners()
 * @method MemoryResolver<T> numberedInJournal(int $number)
 * @method MemoryResolver<T> withReference(string|int $reference)
 * @method MemoryResolver<T> createdBefore(CarbonImmutable $moment)
 * @method MemoryResolver<T> createdAfter(CarbonImmutable $moment)
 * @method MemoryResolver<T> oldestFirst()
 * @method MemoryResolver<T> newestFirst()
 * @method MemoryResolver<T> updatedSince(CarbonImmutable $moment)
 * @method MemoryResolver<T> ofNumberGroup(string $numberGroupId)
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
     * A memory that is not there, or not the caller's, is unavailable.
     */
    protected static function missing(string $id): Exception
    {
        return RecordUnavailable::forModel(Memory::class, $id);
    }
}
