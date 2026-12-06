<?php

declare(strict_types=1);

namespace App\Resolvers\Profiles;

use App\Profiles\Models\ProfileDraft;
use App\Profiles\ProfileKey;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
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
 * @method ProfileDraftResolver one(string $id)
 * @method ProfileDraftResolver option(string $id)
 * @method ProfileDraftResolver collection(string ...$ids)
 * @method ProfileDraftResolver paginator(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection forProfile(ProfileKey $profile)
 * @method ProfileDraftResolver forProfileOrNew(ProfileKey $profile)
 * @method ProfileDraftResolver lockedFor(ProfileKey $profile)
 * @method ProfileDraftResolver lockedForProfiles(list $profiles)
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
     * The profile's draft with its current revision; none before the first.
     *
     * @return ScopedRecordSelection<ProfileDraft>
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
