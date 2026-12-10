<?php

declare(strict_types=1);

namespace Domain\Memory\Resolvers;

use App\Actors\ActorReference;
use App\Records\Exceptions\RecordUnavailable;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\Delegates\PaginatorResolver;
use App\Support\Resolver\Enums\ReadLock;
use App\Support\Resolver\ModelResolver;
use Carbon\CarbonImmutable;
use Domain\Memory\Models\Memory;
use Exception;
use Illuminate\Pagination\LengthAwarePaginator;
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
 * Written by php tools/refactor resolver-methods:
 *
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
 *
 * @deprecated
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
     * The record of the id; a missing one is refused by name.
     *
     * @return MemoryResolver<Memory>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The record of the id, or none.
     *
     * @return MemoryResolver<Option<Memory>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every record of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return MemoryResolver<Collection<int, Memory>>
     */
    public static function collection(string|array ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * One page of the records of the ids, the page the request asks for; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return MemoryResolver<LengthAwarePaginator<int, Memory>>
     */
    public static function paginator(string|array ...$ids): self
    {
        return self::delegateTo(PaginatorResolver::byId(...$ids));
    }

    /**
     * A memory that is not there, or not the caller's, is unavailable.
     */
    protected static function missing(string $id): Exception
    {
        return RecordUnavailable::forModel(Memory::class, $id);
    }
}
