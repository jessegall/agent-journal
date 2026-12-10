<?php

declare(strict_types=1);

namespace Domain\Profiles\Resolvers;

use App\Support\Resolver\ModelResolver;
use Domain\Profiles\Models\ProfileDraft;
use Domain\Profiles\Resolvers\Concerns\ProfileDraftResolverIdeSupport;
use Domain\Profiles\Resolvers\Scopes\ProfileDraftResolverScopes;
use PhpOption\Option;
use Illuminate\Support\Collection;
use App\Support\Resolver\Enums\ReadLock;
use App\Sessions\Support\StartProfileKey;
use Carbon\CarbonImmutable;

/**
 * The ProfileDraft records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, ProfileDraft>
 *
 * Written by php tools/refactor resolver-methods:
 * @method static ProfileDraftResolver<ProfileDraft> one(string $id)
 * @method static ProfileDraftResolver<Option<ProfileDraft>> option(string $id)
 * @method static ProfileDraftResolver<Collection<int, ProfileDraft>> collection(string|iterable ...$ids)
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
}
