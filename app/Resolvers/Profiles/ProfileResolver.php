<?php

declare(strict_types=1);

namespace App\Resolvers\Profiles;

use App\Actors\ActorReference;
use App\Actors\Enums\ActorAbility;
use App\Profiles\Exceptions\ProfileDraftRefused;
use App\Profiles\Exceptions\ProfileMissing;
use App\Profiles\Models\Profile;
use App\Profiles\ProfileKey;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Profiles\Generated\ProfileResolverMakers;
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
 * The Profile records a caller may read: every method reads within them.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements SubjectResolver<Profile>
 *
 * @method static ProfileResolver<Profile> & RecordResolver<Profile> oneById(string $id)
 * @method static ProfileResolver<Option<Profile>> & OptionResolver<Profile> optionalById(string $id)
 * @method static ProfileResolver<Collection<int, Profile>> & CollectionResolver<Profile> manyById(string ...$ids)
 * @method static ProfileResolver<LengthAwarePaginator<int, Profile>> & PaginatorResolver<Profile> pageById(RecordPage $page, string ...$ids)
 * @method static ScopedRecordSelection<Profile, ProfileResolver<Profile> & RecordResolver<Profile>, ProfileResolver<Option<Profile>> & OptionResolver<Profile>, ProfileResolver<Collection<int, Profile>> & CollectionResolver<Profile>, ProfileResolver<LengthAwarePaginator<int, Profile>> & PaginatorResolver<Profile>> byKey(ProfileKey $key)
 * @method static ScopedRecordSelection<Profile, ProfileResolver<Profile> & RecordResolver<Profile>, ProfileResolver<Option<Profile>> & OptionResolver<Profile>, ProfileResolver<Collection<int, Profile>> & CollectionResolver<Profile>, ProfileResolver<LengthAwarePaginator<int, Profile>> & PaginatorResolver<Profile>> current()
 * @method static ScopedRecordSelection<Profile, ProfileResolver<Profile> & RecordResolver<Profile>, ProfileResolver<Option<Profile>> & OptionResolver<Profile>, ProfileResolver<Collection<int, Profile>> & CollectionResolver<Profile>, ProfileResolver<LengthAwarePaginator<int, Profile>> & PaginatorResolver<Profile>> currentWithKeys(list<string> $keys)
 * @method static ScopedRecordSelection<Profile, ProfileResolver<Profile> & RecordResolver<Profile>, ProfileResolver<Option<Profile>> & OptionResolver<Profile>, ProfileResolver<Collection<int, Profile>> & CollectionResolver<Profile>, ProfileResolver<LengthAwarePaginator<int, Profile>> & PaginatorResolver<Profile>> listed(int $limit)
 * @method static ProfileResolver<bool> hasCurrent(ProfileKey $key)
 * @method static ProfileResolver<Profile> scriptsEditableBy(ProfileKey $profile, ActorReference $actor)
 */
class ProfileResolver extends ModelResolver implements SubjectResolver
{
    /**
     * @use ProfileResolverMakers<T>
     */
    use ProfileResolverMakers;

    /**
     * The profile with this key, retired or not, locked until the transaction ends.
     *
     * @return ScopedRecordSelection<Profile, ProfileResolver<Profile> & RecordResolver<Profile>, ProfileResolver<Option<Profile>> & OptionResolver<Profile>, ProfileResolver<Collection<int, Profile>> & CollectionResolver<Profile>, ProfileResolver<LengthAwarePaginator<int, Profile>> & PaginatorResolver<Profile>>
     */
    protected static function scopeByKey(ProfileKey $key): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->withKey($key))
            ->refusing(ProfileMissing::for($key));
    }

    /**
     * Every current profile the user picks, by key: the system profiles only the journal runs are left out.
     *
     * @return ScopedRecordSelection<Profile, ProfileResolver<Profile> & RecordResolver<Profile>, ProfileResolver<Option<Profile>> & OptionResolver<Profile>, ProfileResolver<Collection<int, Profile>> & CollectionResolver<Profile>, ProfileResolver<LengthAwarePaginator<int, Profile>> & PaginatorResolver<Profile>>
     */
    protected static function scopeCurrent(): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->listed()->unretired()->inKeyOrder());
    }

    /**
     * The current profiles among these keys, by key; a retired or unknown key is left out.
     *
     * @param  list<string>  $keys
     * @return ScopedRecordSelection<Profile, ProfileResolver<Profile> & RecordResolver<Profile>, ProfileResolver<Option<Profile>> & OptionResolver<Profile>, ProfileResolver<Collection<int, Profile>> & CollectionResolver<Profile>, ProfileResolver<LengthAwarePaginator<int, Profile>> & PaginatorResolver<Profile>>
     */
    protected static function scopeCurrentWithKeys(array $keys): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->withKeys($keys)->unretired()->inKeyOrder());
    }

    /**
     * Every profile the user sees, current ones and retired ones, by key; the system profiles are left out.
     *
     * @return ScopedRecordSelection<Profile, ProfileResolver<Profile> & RecordResolver<Profile>, ProfileResolver<Option<Profile>> & OptionResolver<Profile>, ProfileResolver<Collection<int, Profile>> & CollectionResolver<Profile>, ProfileResolver<LengthAwarePaginator<int, Profile>> & PaginatorResolver<Profile>>
     */
    protected static function scopeListed(int $limit): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->listed()->inKeyOrder()->limit($limit));
    }

    /**
     * Whether a profile with this key is in use.
     *
     * @return ProfileResolver<bool>
     */
    protected static function scopeHasCurrent(ProfileKey $key): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readHasCurrent($query, $key));
    }

    /**
     * @param  JournalBuilder<Profile>  $query
     */
    private static function readHasCurrent(JournalBuilder $query, ProfileKey $key): bool
    {
        return $query->withKey($key)->unretired()->exists();
    }

    /**
     * The profile, locked, for an actor about to work on its script; an actor that edits scripts only through a
     * binding must be bound to it.
     *
     * @return ProfileResolver<Profile>
     */
    protected static function scopeScriptsEditableBy(ProfileKey $profile, ActorReference $actor): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readScriptsEditableBy($query, $profile, $actor));
    }

    /**
     * @param  JournalBuilder<Profile>  $query
     *
     * @throws ProfileMissing
     * @throws ProfileDraftRefused when the actor edits through a binding and is not bound to the profile
     */
    private static function readScriptsEditableBy(
        JournalBuilder $query,
        ProfileKey $profile,
        ActorReference $actor,
    ): Profile {
        $record = $query->withKey($profile)->firstOr(ProfileMissing::throwing()->for($profile));

        if (ActorAbility::EditsScriptsThroughBinding->isHeldBy($actor)) {
            ScriptEditorBindingResolver::boundEditorFor($profile, $actor)->resolve();
        }

        return $record;
    }
}
