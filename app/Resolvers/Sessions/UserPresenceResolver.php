<?php

declare(strict_types=1);

namespace App\Resolvers\Sessions;

use App\Actors\PresenceWindow;
use App\Sessions\Models\UserPresence;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The UserPresence records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, UserPresence>
 *
 * @method UserPresenceResolver one(string $id)
 * @method UserPresenceResolver option(string $id)
 * @method UserPresenceResolver collection(string ...$ids)
 * @method UserPresenceResolver paginator(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection forUser(string $userId)
 * @method UserPresenceResolver countFreshAmong(CarbonImmutable $observedAt, PresenceWindow $window, list $ids)
 */
class UserPresenceResolver extends ModelResolver
{
    /**
     * @return class-string<UserPresence>
     */
    public static function modelClass(): string
    {
        return UserPresence::class;
    }

    /**
     * The user's presence, locked until the transaction ends.
     *
     * @return ScopedRecordSelection<UserPresence>
     */
    protected static function scopeForUser(string $userId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofUser($userId));
    }

    /**
     * How many of these users are present at the moment within the window.
     *
     * @param  list<string>  $ids
     * @return UserPresenceResolver<int>
     */
    protected static function scopeCountFreshAmong(CarbonImmutable $observedAt, PresenceWindow $window, array $ids): self
    {
        return self::reading(
            static fn (JournalBuilder $query) => self::readCountFreshAmong($query, $observedAt, $window, $ids),
        );
    }

    /**
     * @param  JournalBuilder<UserPresence>  $query
     * @param  list<string>  $ids
     */
    private static function readCountFreshAmong(
        JournalBuilder $query,
        CarbonImmutable $observedAt,
        PresenceWindow $window,
        array $ids,
    ): int {
        return $query->freshAt($observedAt, $window)->ofUsers($ids)->count();
    }
}
