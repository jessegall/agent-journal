<?php

declare(strict_types=1);

namespace App\Resolvers\Access;

use App\Access\Models\User;
use App\Actors\PresenceWindow;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Carbon\CarbonImmutable;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The target resolver of the journal's users; who may see a user is decided where the user is shown, never here.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, User>
 *
 * @method UserResolver<User> one(string $id)
 * @method UserResolver<Option<User>> option(string $id)
 * @method UserResolver collection(string ...$ids)
 * @method UserResolver paginator(RecordPage $page, string ...$ids)
 * @method UserResolver<int> countPresentAmong(list $ids, CarbonImmutable $observedAt, PresenceWindow $window)
 * @method ScopedRecordSelection withEmail(string $email)
 * @method UserResolver<string|null> ownerIdFor(string $email)
 * @method UserResolver<list<string>> enabledIds(int $limit)
 * @method UserResolver<bool> isEnabledUser(string $id)
 * @method ScopedRecordSelection byIdAmong(list $ids)
 *
 * @phpstan-method UserResolver<Collection<int, User>> collection(string ...$ids)
 * @phpstan-method UserResolver<LengthAwarePaginator<int, User>> paginator(RecordPage $page, string ...$ids)
 */
class UserResolver extends ModelResolver
{
    /**
     * @return class-string<User>
     */
    public static function modelClass(): string
    {
        return User::class;
    }

    /**
     * How many of these users were present at the moment, within the window.
     *
     * @param  list<string>  $ids
     * @return UserResolver<int>
     */
    protected static function scopeCountPresentAmong(array $ids, CarbonImmutable $observedAt, PresenceWindow $window): self
    {
        return self::reading(static fn (JournalBuilder $query) => $query->whereKey($ids)->presentAt($observedAt, $window)->count());
    }

    /**
     * The user with this email; a missing one fails the read.
     *
     * @return ScopedRecordSelection<User>
     */
    protected static function scopeWithEmail(string $email): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->withEmail($email));
    }

    /**
     * The id of the user with this email address, the journal's owner; none when no such user exists yet.
     *
     * @return UserResolver<string|null>
     */
    protected static function scopeOwnerIdFor(string $email): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readOwnerIdFor($query, $email));
    }

    /**
     * @param  JournalBuilder<User>  $query
     */
    private static function readOwnerIdFor(JournalBuilder $query, string $email): string|null
    {
        $id = $query->withEmail($email)->value('id');

        if (is_string($id)) {
            return $id;
        }

        return null;
    }

    /**
     * The ids of the users not disabled, by name, at most this many.
     *
     * @return UserResolver<list<string>>
     */
    protected static function scopeEnabledIds(int $limit): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readEnabledIds($query, $limit));
    }

    /**
     * @param  JournalBuilder<User>  $query
     * @return list<string>
     */
    private static function readEnabledIds(JournalBuilder $query, int $limit): array
    {
        $userIds = $query
            ->enabled()
            ->byName()
            ->limit($limit)
            ->pluck('id')
            ->all();

        $ids = array_map(strval(...), $userIds);

        return array_values($ids);
    }

    /**
     * Whether a user of the id exists and is not disabled.
     *
     * @return UserResolver<bool>
     */
    protected static function scopeIsEnabledUser(string $id): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readIsEnabledUser($query, $id));
    }

    /**
     * @param  JournalBuilder<User>  $query
     */
    private static function readIsEnabledUser(JournalBuilder $query, string $id): bool
    {
        return $query->whereKey($id)->enabled()->exists();
    }

    /**
     * These users, in id order.
     *
     * @param  list<string>  $ids
     * @return ScopedRecordSelection<User>
     */
    protected static function scopeByIdAmong(array $ids): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->whereKey($ids)->byId());
    }
}
