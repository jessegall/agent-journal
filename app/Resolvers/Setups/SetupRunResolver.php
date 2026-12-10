<?php

declare(strict_types=1);

namespace App\Resolvers\Setups;

use App\Resolvers\Setups\Concerns\SetupRunResolverIdeSupport;
use App\Resolvers\Setups\Scopes\SetupRunResolverScopes;
use App\Setups\Models\SetupRun;
use App\Support\Resolver\ModelResolver;
use PhpOption\Option;
use Illuminate\Support\Collection;
use App\Support\Resolver\Enums\ReadLock;
use App\Actors\ActorReference;
use Carbon\CarbonImmutable;

/**
 * The SetupRun records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, SetupRun>
 *
 * Written by php tools/refactor resolver-methods:
 * @method static SetupRunResolver<SetupRun> one(string $id)
 * @method static SetupRunResolver<Option<SetupRun>> option(string $id)
 * @method static SetupRunResolver<Collection<int, SetupRun>> collection(string|iterable ...$ids)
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
}
