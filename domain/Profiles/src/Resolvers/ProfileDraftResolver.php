<?php

declare(strict_types=1);

namespace Domain\Profiles\Resolvers;

use App\Sessions\Support\StartProfileKey;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\Enums\ReadLock;
use App\Support\Resolver\ModelResolver;
use Carbon\CarbonImmutable;
use Domain\Profiles\Models\ProfileDraft;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The ProfileDraft records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, ProfileDraft>
 *
 * Written by php tools/refactor resolver-methods:
 *
 * @method ProfileDraftResolver<T> byId(string $id)
 * @method ProfileDraftResolver<T> byIds(list<string> $ids)
 * @method ProfileDraftResolver<T> locked(ReadLock $mode = ReadLock::Update)
 * @method ProfileDraftResolver<T> ignoringMissing()
 * @method ProfileDraftResolver<T> ofProfile(StartProfileKey $profile)
 * @method ProfileDraftResolver<T> ofProfiles(list<string> $profiles)
 * @method ProfileDraftResolver<T> inProfileOrder()
 * @method ProfileDraftResolver<T> createdBefore(CarbonImmutable $moment)
 * @method ProfileDraftResolver<T> createdAfter(CarbonImmutable $moment)
 * @method ProfileDraftResolver<T> oldestFirst()
 * @method ProfileDraftResolver<T> newestFirst()
 * @method ProfileDraftResolver<T> updatedSince(CarbonImmutable $moment)
 */
class ProfileDraftResolver extends ModelResolver
{
    /**
     * @return class-string<ProfileDraft>
     */
    public static function modelClass(): string
    {
        return ProfileDraft::class;
    }

    /**
     * The record of the id; a missing one is refused by name.
     *
     * @return ProfileDraftResolver<ProfileDraft>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The record of the id, or none.
     *
     * @return ProfileDraftResolver<Option<ProfileDraft>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every record of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|iterable<mixed>  ...$ids  ids one by one, in lists or in nested lists
     * @return ProfileDraftResolver<Collection<int, ProfileDraft>>
     */
    public static function collection(string|iterable ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }
}
