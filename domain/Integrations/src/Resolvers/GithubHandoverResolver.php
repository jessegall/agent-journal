<?php

declare(strict_types=1);

namespace Domain\Integrations\Resolvers;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Support\Resolver\Delegates\CollectionResolver;
use App\Deprecated\Support\Resolver\Delegates\OneResolver;
use App\Deprecated\Support\Resolver\Delegates\OptionResolver;
use App\Deprecated\Support\Resolver\Delegates\PaginatorResolver;
use App\Deprecated\Support\Resolver\Enums\ReadLock;
use App\Deprecated\Support\Resolver\ModelResolver;
use Carbon\CarbonImmutable;
use Domain\Integrations\Exceptions\GithubHandoverRefused;
use Domain\Integrations\Models\GithubHandover;
use Exception;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The GithubHandover records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, GithubHandover>
 *
 * Written by php tools/refactor resolver-methods:
 *
 * @method GithubHandoverResolver<T> byId(string $id)
 * @method GithubHandoverResolver<T> byIds(list<string> $ids)
 * @method GithubHandoverResolver<T> locked(ReadLock $mode = ReadLock::Update)
 * @method GithubHandoverResolver<T> ignoringMissing()
 * @method GithubHandoverResolver<T> waitingOn(string $codeDigest)
 * @method GithubHandoverResolver<T> acrossActors()
 * @method GithubHandoverResolver<T> ownedBy(ActorReference $actor)
 * @method GithubHandoverResolver<T> byActor(ActorReference $actor)
 * @method GithubHandoverResolver<T> acrossOwners()
 * @method GithubHandoverResolver<T> createdBefore(CarbonImmutable $moment)
 * @method GithubHandoverResolver<T> createdAfter(CarbonImmutable $moment)
 * @method GithubHandoverResolver<T> oldestFirst()
 * @method GithubHandoverResolver<T> newestFirst()
 * @method GithubHandoverResolver<T> updatedSince(CarbonImmutable $moment)
 *
 * @deprecated
 */
class GithubHandoverResolver extends ModelResolver
{
    /**
     * @return class-string<GithubHandover>
     */
    public static function modelClass(): string
    {
        return GithubHandover::class;
    }

    /**
     * The record of the id; a missing one is refused by name.
     *
     * @return GithubHandoverResolver<GithubHandover>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The record of the id, or none.
     *
     * @return GithubHandoverResolver<Option<GithubHandover>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every record of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return GithubHandoverResolver<Collection<int, GithubHandover>>
     */
    public static function collection(string|array ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * One page of the records of the ids, the page the request asks for; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return GithubHandoverResolver<LengthAwarePaginator<int, GithubHandover>>
     */
    public static function paginator(string|array ...$ids): self
    {
        return self::delegateTo(PaginatorResolver::byId(...$ids));
    }

    /**
     * A handover is read in scope only by the code it waits on, so finding none means the code is unknown.
     */
    protected static function missingInScope(): Exception
    {
        return GithubHandoverRefused::codeUnknown();
    }
}
