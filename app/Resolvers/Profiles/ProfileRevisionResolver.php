<?php

declare(strict_types=1);

namespace App\Resolvers\Profiles;

use App\Profiles\Exceptions\ProfileMissing;
use App\Profiles\Models\Profile;
use App\Profiles\Models\ProfileRevision;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Profiles\Generated\ProfileRevisionResolverMakers;
use App\Scripts\Data\ScriptSource;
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
 * The ProfileRevision records a caller may read: every method reads within them.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements SubjectResolver<ProfileRevision>
 *
 * @method static ProfileRevisionResolver<ProfileRevision> & RecordResolver<ProfileRevision> oneById(string $id)
 * @method static ProfileRevisionResolver<Option<ProfileRevision>> & OptionResolver<ProfileRevision> optionalById(string $id)
 * @method static ProfileRevisionResolver<Collection<int, ProfileRevision>> & CollectionResolver<ProfileRevision> manyById(string ...$ids)
 * @method static ProfileRevisionResolver<LengthAwarePaginator<int, ProfileRevision>> & PaginatorResolver<ProfileRevision> pageById(RecordPage $page, string ...$ids)
 * @method static ScopedRecordSelection<ProfileRevision, ProfileRevisionResolver<ProfileRevision> & RecordResolver<ProfileRevision>, ProfileRevisionResolver<Option<ProfileRevision>> & OptionResolver<ProfileRevision>, ProfileRevisionResolver<Collection<int, ProfileRevision>> & CollectionResolver<ProfileRevision>, ProfileRevisionResolver<LengthAwarePaginator<int, ProfileRevision>> & PaginatorResolver<ProfileRevision>> currentFor(Profile $profile)
 * @method static ProfileRevisionResolver<ProfileRevision> numbered(Profile $profile, int $revision)
 * @method static ProfileRevisionResolver<array<string, ScriptSource>> currentSources(list<string> $keys)
 * @method static ProfileRevisionResolver<int> nextRevisionFor(Profile $profile)
 */
class ProfileRevisionResolver extends ModelResolver implements SubjectResolver
{
    /**
     * @use ProfileRevisionResolverMakers<T>
     */
    use ProfileRevisionResolverMakers;

    /**
     * The profile's current revision; a profile without an activated revision is missing.
     *
     * @return ScopedRecordSelection<ProfileRevision, ProfileRevisionResolver<ProfileRevision> & RecordResolver<ProfileRevision>, ProfileRevisionResolver<Option<ProfileRevision>> & OptionResolver<ProfileRevision>, ProfileRevisionResolver<Collection<int, ProfileRevision>> & CollectionResolver<ProfileRevision>, ProfileRevisionResolver<LengthAwarePaginator<int, ProfileRevision>> & PaginatorResolver<ProfileRevision>>
     */
    protected static function scopeCurrentFor(Profile $profile): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->ofProfile($profile)
            ->whereKey($profile->current_revision_id))
            ->refusing(ProfileMissing::for($profile->key));
    }

    /**
     * The profile's revision with this number.
     *
     * @return ProfileRevisionResolver<ProfileRevision>
     */
    protected static function scopeNumbered(Profile $profile, int $revision): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readNumbered($query, $profile, $revision));
    }

    /**
     * @param  JournalBuilder<ProfileRevision>  $query
     */
    private static function readNumbered(JournalBuilder $query, Profile $profile, int $revision): ProfileRevision
    {
        return $query->ofProfile($profile)->atRevision($revision)->firstOrFail();
    }

    /**
     * The script source of each profile's current revision, by profile key.
     *
     * @param  list<string>  $keys
     * @return ProfileRevisionResolver<array<string, ScriptSource>>
     */
    protected static function scopeCurrentSources(array $keys): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readCurrentSources($query, $keys));
    }

    /**
     * @param  JournalBuilder<ProfileRevision>  $query
     * @param  list<string>  $keys
     * @return array<string, ScriptSource>
     */
    private static function readCurrentSources(JournalBuilder $query, array $keys): array
    {
        if ($keys === []) {
            return [];
        }

        $found = $query->currentOfProfiles($keys)
            ->select(['profiles.key as profile_key', 'profile_revisions.script_source'])
            ->get()
            ->mapWithKeys(fn (ProfileRevision $revision) => [
                (string) $revision->getAttribute('profile_key') => $revision->script_source,
            ])->all();

        $withoutRevision = array_fill_keys($keys, ScriptSource::none());

        return [
            ...$withoutRevision,
            ...$found,
        ];
    }

    /**
     * The number the profile's next revision takes.
     *
     * @return ProfileRevisionResolver<int>
     */
    protected static function scopeNextRevisionFor(Profile $profile): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readNextRevisionFor($query, $profile));
    }

    /**
     * @param  JournalBuilder<ProfileRevision>  $query
     */
    private static function readNextRevisionFor(JournalBuilder $query, Profile $profile): int
    {
        return (int) $query->ofProfile($profile)->max('revision') + 1;
    }
}
