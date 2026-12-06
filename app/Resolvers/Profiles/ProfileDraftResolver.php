<?php

declare(strict_types=1);

namespace App\Resolvers\Profiles;

use App\Profiles\Models\ProfileDraft;
use App\Profiles\ProfileKey;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Profiles\Generated\ProfileDraftResolverMakers;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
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
 * @implements SubjectResolver<ProfileDraft>
 *
 * @method static ProfileDraftResolver<ProfileDraft> & RecordResolver<ProfileDraft> oneById(string $id)
 * @method static ProfileDraftResolver<Option<ProfileDraft>> & OptionResolver<ProfileDraft> optionalById(string $id)
 * @method static ProfileDraftResolver<Collection<int, ProfileDraft>> & CollectionResolver<ProfileDraft> manyById(string ...$ids)
 * @method static ProfileDraftResolver<LengthAwarePaginator<int, ProfileDraft>> & PaginatorResolver<ProfileDraft> pageById(RecordPage $page, string ...$ids)
 * @method static ScopedRecordSelection<ProfileDraft, ProfileDraftResolver<ProfileDraft> & RecordResolver<ProfileDraft>, ProfileDraftResolver<Option<ProfileDraft>> & OptionResolver<ProfileDraft>, ProfileDraftResolver<Collection<int, ProfileDraft>> & CollectionResolver<ProfileDraft>, ProfileDraftResolver<LengthAwarePaginator<int, ProfileDraft>> & PaginatorResolver<ProfileDraft>> forProfile(ProfileKey $profile)
 * @method static ProfileDraftResolver<ProfileDraft> forProfileOrNew(ProfileKey $profile)
 * @method static ProfileDraftResolver<ProfileDraft> lockedFor(ProfileKey $profile)
 * @method static ProfileDraftResolver<array<string, ProfileDraft>> lockedForProfiles(list<string> $profiles)
 */
class ProfileDraftResolver extends ModelResolver implements SubjectResolver
{
    /**
     * @use ProfileDraftResolverMakers<T>
     */
    use ProfileDraftResolverMakers;

    /**
     * The profile's draft with its current revision; none before the first.
     *
     * @return ScopedRecordSelection<ProfileDraft, ProfileDraftResolver<ProfileDraft> & RecordResolver<ProfileDraft>, ProfileDraftResolver<Option<ProfileDraft>> & OptionResolver<ProfileDraft>, ProfileDraftResolver<Collection<int, ProfileDraft>> & CollectionResolver<ProfileDraft>, ProfileDraftResolver<LengthAwarePaginator<int, ProfileDraft>> & PaginatorResolver<ProfileDraft>>
     */
    protected static function scopeForProfile(ProfileKey $profile): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->with('currentRevision')->ofProfile($profile));
    }

    /**
     * The profile's draft, or an empty one at revision 0 when nobody saved one yet.
     *
     * @return ProfileDraftResolver<ProfileDraft>
     */
    protected static function scopeForProfileOrNew(ProfileKey $profile): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readForProfileOrNew($query, $profile));
    }

    /**
     * The profile's draft with its current revision, locked, for an edit; the caller has made sure it exists.
     *
     * @return ProfileDraftResolver<ProfileDraft>
     */
    protected static function scopeLockedFor(ProfileKey $profile): self
    {
        return self::reading(
            static fn (JournalBuilder $query) => self::readLockedForProfiles($query, [$profile->key])[$profile->key],
        );
    }

    /**
     * The drafts of these profiles with their current revisions, locked, by profile key.
     *
     * @param  list<string>  $profiles
     * @return ProfileDraftResolver<array<string, ProfileDraft>>
     */
    protected static function scopeLockedForProfiles(array $profiles): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readLockedForProfiles($query, $profiles));
    }

    /**
     * @param  JournalBuilder<ProfileDraft>  $query
     */
    private static function readForProfileOrNew(JournalBuilder $query, ProfileKey $profile): ProfileDraft
    {
        $existing = $query->with('currentRevision')->ofProfile($profile)->first();

        return $existing ?? ProfileDraft::createForProfile($profile);
    }

    /**
     * @param  JournalBuilder<ProfileDraft>  $query
     * @param  list<string>  $profiles
     * @return array<string, ProfileDraft>
     */
    private static function readLockedForProfiles(JournalBuilder $query, array $profiles): array
    {
        return $query
            ->locked()
            ->ofProfiles($profiles)
            ->inProfileOrder()
            ->with('currentRevision')
            ->get()
            ->keyBy('profile_key')
            ->all();
    }
}
