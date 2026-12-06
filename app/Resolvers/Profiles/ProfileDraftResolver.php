<?php

declare(strict_types=1);

namespace App\Resolvers\Profiles;

use App\Profiles\Models\ProfileDraft;
use App\Profiles\ProfileKey;
use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Resolvers\Profiles\Generated\ProfileDraftResolverMakers;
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
 * The ProfileDraft records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in ProfileDraftResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<ProfileDraft>
 *
 * @method static ScopedRecords<ProfileDraft, ProfileDraftResolver<ProfileDraft> & RecordResolver<ProfileDraft>, ProfileDraftResolver<Option<ProfileDraft>> & OptionResolver<ProfileDraft>, ProfileDraftResolver<Collection<int, ProfileDraft>> & CollectionResolver<ProfileDraft>, ProfileDraftResolver<LengthAwarePaginator<int, ProfileDraft>> & PaginatorResolver<ProfileDraft>> ofProfile(ProfileKey $profile)
 */
class ProfileDraftResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use ProfileDraftResolverMakers<T>
     */
    use ProfileDraftResolverMakers;

    /**
     * The profile's draft with its current revision; none before the first.
     *
     * @return ScopedRecords<ProfileDraft, ProfileDraftResolver<ProfileDraft> & RecordResolver<ProfileDraft>, ProfileDraftResolver<Option<ProfileDraft>> & OptionResolver<ProfileDraft>, ProfileDraftResolver<Collection<int, ProfileDraft>> & CollectionResolver<ProfileDraft>, ProfileDraftResolver<LengthAwarePaginator<int, ProfileDraft>> & PaginatorResolver<ProfileDraft>>
     */
    protected static function scopeOfProfile(ProfileKey $profile): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->with('currentRevision')->ofProfile($profile));
    }
}
