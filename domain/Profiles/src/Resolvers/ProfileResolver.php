<?php

declare(strict_types=1);

namespace Domain\Profiles\Resolvers;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Sessions\Support\StartProfileKey;
use App\Deprecated\Support\Resolver\Delegates\CollectionResolver;
use App\Deprecated\Support\Resolver\Delegates\OneResolver;
use App\Deprecated\Support\Resolver\Delegates\OptionResolver;
use App\Deprecated\Support\Resolver\Delegates\PaginatorResolver;
use App\Deprecated\Support\Resolver\Enums\ReadLock;
use App\Deprecated\Support\Resolver\ModelResolver;
use Carbon\CarbonImmutable;
use Domain\Profiles\Models\Profile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The Profile records a caller may read: every method reads within them.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, Profile>
 *
 * Written by php tools/refactor resolver-methods:
 *
 * @method ProfileResolver<T> byId(string $id)
 * @method ProfileResolver<T> byIds(list<string> $ids)
 * @method ProfileResolver<T> locked(ReadLock $mode = ReadLock::Update)
 * @method ProfileResolver<T> ignoringMissing()
 * @method ProfileResolver<T> withKey(StartProfileKey $key)
 * @method ProfileResolver<T> scriptsEditableBy(StartProfileKey $key, ActorReference $actor)
 * @method ProfileResolver<T> withKeys(list<StartProfileKey|string> $keys)
 * @method ProfileResolver<T> unretired()
 * @method ProfileResolver<T> listed()
 * @method ProfileResolver<T> listPage()
 * @method ProfileResolver<T> inKeyOrder()
 * @method ProfileResolver<T> createdBefore(CarbonImmutable $moment)
 * @method ProfileResolver<T> createdAfter(CarbonImmutable $moment)
 * @method ProfileResolver<T> oldestFirst()
 * @method ProfileResolver<T> newestFirst()
 * @method ProfileResolver<T> updatedSince(CarbonImmutable $moment)
 *
 * @deprecated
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

    /**
     * The record of the id; a missing one is refused by name.
     *
     * @return ProfileResolver<Profile>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The record of the id, or none.
     *
     * @return ProfileResolver<Option<Profile>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every record of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return ProfileResolver<Collection<int, Profile>>
     */
    public static function collection(string|array ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * One page of the records of the ids, the page the request asks for; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return ProfileResolver<LengthAwarePaginator<int, Profile>>
     */
    public static function paginator(string|array ...$ids): self
    {
        return self::delegateTo(PaginatorResolver::byId(...$ids));
    }
}
