<?php

declare(strict_types=1);

namespace Domain\Profiles\Resolvers;

use App\Models\Support\JournalBuilder;
use App\Sessions\Exceptions\ProfileMissing;
use App\Sessions\Support\StartProfileKey;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecordSelection;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Resolvers\Scopes\ProfileResolverScopes;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The Profile records a caller may read: every method reads within them.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, Profile>
 */
class ProfileResolver extends ModelResolver
{
    use ProfileResolverScopes;

    /**
     * @return class-string<Profile>
     */
    public static function modelClass(): string
    {
        return Profile::class;
    }

    /**
     * The Profile of the id; a missing one is refused by name.
     *
     * @return ProfileResolver<Profile>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The Profile of the id, or none.
     *
     * @return ProfileResolver<Option<Profile>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every Profile of the ids, in key order; a missing one is refused by name.
     *
     * @return ProfileResolver<Collection<int, Profile>>
     */
    public static function collection(string ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * The profile with this key, retired or not, locked until the transaction ends.
     *
     * @return ScopedRecordSelection<Profile>
     */
    public static function byKey(StartProfileKey $key): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->withKey($key))
            ->refusing(ProfileMissing::for($key));
    }

    /**
     * Every current profile the user picks, by key: the system profiles only the journal runs are left out.
     *
     * @return ScopedRecordSelection<Profile>
     */
    public static function current(): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->listed()->unretired()->inKeyOrder());
    }

    /**
     * The profiles under these keys, retired or not, with their current revisions.
     *
     * @param  list<string>  $keys
     * @return ScopedRecordSelection<Profile>
     */
    public static function withKeysAndRevisions(array $keys): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->withKeys($keys)->with('currentRevision'));
    }

    /**
     * Every profile the user sees, current ones and retired ones, by key; the system profiles are left out.
     *
     * @return ScopedRecordSelection<Profile>
     */
    public static function listed(int $limit): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->listed()
            ->inKeyOrder()
            ->limit($limit)
            ->with('skillAccesses'));
    }

    /**
     * Whether a profile with this key is in use.
     *
     * @return ProfileResolver<bool>
     */
    public static function hasCurrent(StartProfileKey $key): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readHasCurrent($query, $key));
    }

    /**
     * @param  JournalBuilder<Profile>  $query
     */
    private static function readHasCurrent(JournalBuilder $query, StartProfileKey $key): bool
    {
        return $query->withKey($key)->unretired()->exists();
    }
}
