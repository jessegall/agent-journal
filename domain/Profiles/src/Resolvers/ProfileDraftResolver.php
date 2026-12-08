<?php

declare(strict_types=1);

namespace Domain\Profiles\Resolvers;

use App\Models\Support\JournalBuilder;
use App\Sessions\Support\StartProfileKey;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecordSelection;
use Domain\Profiles\Models\ProfileDraft;
use Domain\Profiles\Resolvers\Scopes\ProfileDraftResolverScopes;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The ProfileDraft records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, ProfileDraft>
 */
class ProfileDraftResolver extends ModelResolver
{
    use ProfileDraftResolverScopes;

    /**
     * @return class-string<ProfileDraft>
     */
    public static function modelClass(): string
    {
        return ProfileDraft::class;
    }

    /**
     * The ProfileDraft of the id; a missing one is refused by name.
     *
     * @return ProfileDraftResolver<ProfileDraft>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The ProfileDraft of the id, or none.
     *
     * @return ProfileDraftResolver<Option<ProfileDraft>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every ProfileDraft of the ids, in key order; a missing one is refused by name.
     *
     * @return ProfileDraftResolver<Collection<int, ProfileDraft>>
     */
    public static function collection(string ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * The profile's draft with its current revision; none before the first.
     *
     * @return ScopedRecordSelection<ProfileDraft>
     */
    public static function forProfile(StartProfileKey $profile): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->with('currentRevision')->ofProfile($profile));
    }

    /**
     * The profile's draft, or an empty one at revision 0 when nobody saved one yet.
     *
     * @return ProfileDraftResolver<ProfileDraft>
     */
    public static function forProfileOrNew(StartProfileKey $profile): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readForProfileOrNew($query, $profile));
    }

    /**
     * The drafts of these profiles with their current revisions, locked, by profile key.
     *
     * @param  list<string>  $profiles
     * @return ProfileDraftResolver<array<string, ProfileDraft>>
     */
    public static function lockedForProfiles(array $profiles): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readLockedForProfiles($query, $profiles));
    }

    /**
     * @param  JournalBuilder<ProfileDraft>  $query
     */
    private static function readForProfileOrNew(JournalBuilder $query, StartProfileKey $profile): ProfileDraft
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
