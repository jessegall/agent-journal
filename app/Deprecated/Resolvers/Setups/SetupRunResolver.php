<?php

declare(strict_types=1);

namespace App\Deprecated\Resolvers\Setups;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Setups\Models\SetupRun;
use App\Deprecated\Support\Resolver\Delegates\CollectionResolver;
use App\Deprecated\Support\Resolver\Delegates\OneResolver;
use App\Deprecated\Support\Resolver\Delegates\OptionResolver;
use App\Deprecated\Support\Resolver\Delegates\PaginatorResolver;
use App\Deprecated\Support\Resolver\Enums\ReadLock;
use App\Deprecated\Support\Resolver\ModelResolver;
use Carbon\CarbonImmutable;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The SetupRun records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, SetupRun>
 *
 * Written by php tools/refactor resolver-methods:
 *
 * @method SetupRunResolver<T> byId(string $id)
 * @method SetupRunResolver<T> byIds(list<string> $ids)
 * @method SetupRunResolver<T> locked(ReadLock $mode = ReadLock::Update)
 * @method SetupRunResolver<T> ignoringMissing()
 * @method SetupRunResolver<T> openInSetupOrder()
 * @method SetupRunResolver<T> acrossActors()
 * @method SetupRunResolver<T> ownedBy(ActorReference $actor)
 * @method SetupRunResolver<T> byActor(ActorReference $actor)
 * @method SetupRunResolver<T> acrossOwners()
 * @method SetupRunResolver<T> createdBefore(CarbonImmutable $moment)
 * @method SetupRunResolver<T> createdAfter(CarbonImmutable $moment)
 * @method SetupRunResolver<T> oldestFirst()
 * @method SetupRunResolver<T> newestFirst()
 * @method SetupRunResolver<T> updatedSince(CarbonImmutable $moment)
 *
 * @deprecated
 */
class SetupRunResolver extends ModelResolver
{
    /**
     * @return class-string<SetupRun>
     */
    public static function modelClass(): string
    {
        return SetupRun::class;
    }

    /**
     * The record of the id; a missing one is refused by name.
     *
     * @return SetupRunResolver<SetupRun>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The record of the id, or none.
     *
     * @return SetupRunResolver<Option<SetupRun>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every record of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return SetupRunResolver<Collection<int, SetupRun>>
     */
    public static function collection(string|array ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * One page of the records of the ids, the page the request asks for; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return SetupRunResolver<LengthAwarePaginator<int, SetupRun>>
     */
    public static function paginator(string|array ...$ids): self
    {
        return self::delegateTo(PaginatorResolver::byId(...$ids));
    }
}
