<?php

declare(strict_types=1);

namespace Domain\Integrations\Resolvers;

use App\Support\Resolver\ModelResolver;
use Domain\Integrations\Exceptions\GithubHandoverRefused;
use Domain\Integrations\Models\GithubHandover;
use Domain\Integrations\Resolvers\Concerns\GithubHandoverResolverIdeSupport;
use Domain\Integrations\Resolvers\Scopes\GithubHandoverResolverScopes;
use Exception;
use PhpOption\Option;
use Illuminate\Support\Collection;
use App\Support\Resolver\Enums\ReadLock;
use App\Actors\ActorReference;
use Carbon\CarbonImmutable;

/**
 * The GithubHandover records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, GithubHandover>
 *
 * Written by php tools/refactor resolver-methods:
 * @method static GithubHandoverResolver<GithubHandover> one(string $id)
 * @method static GithubHandoverResolver<Option<GithubHandover>> option(string $id)
 * @method static GithubHandoverResolver<Collection<int, GithubHandover>> collection(string|iterable ...$ids)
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
     * A handover is read in scope only by the code it waits on, so finding none means the code is unknown.
     */
    protected static function missingInScope(): Exception
    {
        return GithubHandoverRefused::codeUnknown();
    }
}
