<?php

declare(strict_types=1);

namespace Domain\Profiles\Resolvers;

use App\Actors\ActorReference;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\Delegates\PaginatorResolver;
use App\Support\Resolver\Enums\ReadLock;
use App\Support\Resolver\ModelResolver;
use Carbon\CarbonImmutable;
use Domain\Profiles\Models\ProfileRun;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The ProfileRun records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, ProfileRun>
 *
 * Written by php tools/refactor resolver-methods:
 *
 * @method ProfileRunResolver<T> byId(string $id)
 * @method ProfileRunResolver<T> byIds(list<string> $ids)
 * @method ProfileRunResolver<T> locked(ReadLock $mode = ReadLock::Update)
 * @method ProfileRunResolver<T> ignoringMissing()
 * @method ProfileRunResolver<T> ofWork(string $work)
 * @method ProfileRunResolver<T> underTrigger(string $reference)
 * @method ProfileRunResolver<T> unfinished()
 * @method ProfileRunResolver<T> newestSequenceFirst()
 * @method ProfileRunResolver<T> acrossActors()
 * @method ProfileRunResolver<T> ownedBy(ActorReference $actor)
 * @method ProfileRunResolver<T> byActor(ActorReference $actor)
 * @method ProfileRunResolver<T> acrossOwners()
 * @method ProfileRunResolver<T> createdBefore(CarbonImmutable $moment)
 * @method ProfileRunResolver<T> createdAfter(CarbonImmutable $moment)
 * @method ProfileRunResolver<T> oldestFirst()
 * @method ProfileRunResolver<T> newestFirst()
 * @method ProfileRunResolver<T> updatedSince(CarbonImmutable $moment)
 */
class ProfileRunResolver extends ModelResolver
{
    /**
     * @return class-string<ProfileRun>
     */
    public static function modelClass(): string
    {
        return ProfileRun::class;
    }

    /**
     * The record of the id; a missing one is refused by name.
     *
     * @return ProfileRunResolver<ProfileRun>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The record of the id, or none.
     *
     * @return ProfileRunResolver<Option<ProfileRun>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every record of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return ProfileRunResolver<Collection<int, ProfileRun>>
     */
    public static function collection(string|array ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * One page of the records of the ids, the page the request asks for; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return ProfileRunResolver<LengthAwarePaginator<int, ProfileRun>>
     */
    public static function paginator(string|array ...$ids): self
    {
        return self::delegateTo(PaginatorResolver::byId(...$ids));
    }
}
