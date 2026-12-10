<?php

declare(strict_types=1);

namespace Domain\Profiles\Resolvers;

use App\Support\Resolver\ModelResolver;
use Domain\Profiles\Models\ProfileRun;
use Domain\Profiles\Resolvers\Concerns\ProfileRunResolverIdeSupport;
use Domain\Profiles\Resolvers\Scopes\ProfileRunResolverScopes;
use PhpOption\Option;
use Illuminate\Support\Collection;
use App\Support\Resolver\Enums\ReadLock;
use App\Actors\ActorReference;
use Carbon\CarbonImmutable;

/**
 * The ProfileRun records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, ProfileRun>
 *
 * Written by php tools/refactor resolver-methods:
 * @method static ProfileRunResolver<ProfileRun> one(string $id)
 * @method static ProfileRunResolver<Option<ProfileRun>> option(string $id)
 * @method static ProfileRunResolver<Collection<int, ProfileRun>> collection(string|iterable ...$ids)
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
}
