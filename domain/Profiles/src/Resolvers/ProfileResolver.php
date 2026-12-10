<?php

declare(strict_types=1);

namespace Domain\Profiles\Resolvers;

use App\Support\Resolver\ModelResolver;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Resolvers\Concerns\ProfileResolverIdeSupport;
use Domain\Profiles\Resolvers\Scopes\ProfileResolverScopes;
use PhpOption\Option;
use Illuminate\Support\Collection;
use App\Support\Resolver\Enums\ReadLock;
use App\Sessions\Support\StartProfileKey;
use App\Actors\ActorReference;
use Carbon\CarbonImmutable;

/**
 * The Profile records a caller may read: every method reads within them.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, Profile>
 *
 * Written by php tools/refactor resolver-methods:
 * @method static ProfileResolver<Profile> one(string $id)
 * @method static ProfileResolver<Option<Profile>> option(string $id)
 * @method static ProfileResolver<Collection<int, Profile>> collection(string|iterable ...$ids)
 * @method ProfileResolver<T> byId(string $id)
 * @method ProfileResolver<T> byIds(list<string> $ids)
 * @method ProfileResolver<T> locked(ReadLock $mode = ReadLock::Update)
 * @method ProfileResolver<T> ignoringMissing()
 * @method ProfileResolver<T> withKey(StartProfileKey $key)
 * @method ProfileResolver<T> scriptsEditableBy(StartProfileKey $key, ActorReference $actor)
 * @method ProfileResolver<T> withKeys(list<string> $keys)
 * @method ProfileResolver<T> unretired()
 * @method ProfileResolver<T> listed()
 * @method ProfileResolver<T> listPage()
 * @method ProfileResolver<T> inKeyOrder()
 * @method ProfileResolver<T> createdBefore(CarbonImmutable $moment)
 * @method ProfileResolver<T> createdAfter(CarbonImmutable $moment)
 * @method ProfileResolver<T> oldestFirst()
 * @method ProfileResolver<T> newestFirst()
 * @method ProfileResolver<T> updatedSince(CarbonImmutable $moment)
 */
class ProfileResolver extends ModelResolver
{
    /**
     * @return class-string<Profile>
     */
    public static function modelClass(): string
    {
        return Profile::class;
    }
}
