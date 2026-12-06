<?php

declare(strict_types=1);

namespace App\Resolvers\Profiles;

use App\Profiles\Exceptions\ProfileMissing;
use App\Profiles\Models\Profile;
use App\Profiles\Models\ProfileRevision;
use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Resolvers\Profiles\Generated\ProfileRevisionResolverMakers;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\CollectionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\OptionResolver;
use App\Support\Resolver\PaginatorResolver;
use App\Support\Resolver\RecordResolver;
use App\Support\Resolver\ScopedRecords;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The ProfileRevision records a caller may read: every method reads within them.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<ProfileRevision>
 *
 * @method static ScopedRecords<ProfileRevision, ProfileRevisionResolver<ProfileRevision> & RecordResolver<ProfileRevision>, ProfileRevisionResolver<Option<ProfileRevision>> & OptionResolver<ProfileRevision>, ProfileRevisionResolver<Collection<int, ProfileRevision>> & CollectionResolver<ProfileRevision>, ProfileRevisionResolver<LengthAwarePaginator<int, ProfileRevision>> & PaginatorResolver<ProfileRevision>> currentOf(Profile $profile)
 */
class ProfileRevisionResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use ProfileRevisionResolverMakers<T>
     */
    use ProfileRevisionResolverMakers;

    /**
     * The profile's current revision; a profile without an activated revision is missing.
     *
     * @return ScopedRecords<ProfileRevision, ProfileRevisionResolver<ProfileRevision> & RecordResolver<ProfileRevision>, ProfileRevisionResolver<Option<ProfileRevision>> & OptionResolver<ProfileRevision>, ProfileRevisionResolver<Collection<int, ProfileRevision>> & CollectionResolver<ProfileRevision>, ProfileRevisionResolver<LengthAwarePaginator<int, ProfileRevision>> & PaginatorResolver<ProfileRevision>>
     */
    protected static function scopeCurrentOf(Profile $profile): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->ofProfile($profile)
            ->whereKey($profile->current_revision_id))
            ->refusing(ProfileMissing::for($profile->key));
    }
}
