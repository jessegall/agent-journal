<?php

declare(strict_types=1);

namespace App\Resolvers\Sessions;

use App\Actors\PresenceWindow;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Sessions\Generated\UserPresenceResolverMakers;
use App\Sessions\Models\UserPresence;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Carbon\CarbonImmutable;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The UserPresence records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in UserPresenceResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements SubjectResolver<UserPresence>
 *
 * @method static UserPresenceResolver<UserPresence> & RecordResolver<UserPresence> oneById(string $id)
 * @method static UserPresenceResolver<Option<UserPresence>> & OptionResolver<UserPresence> optionalById(string $id)
 * @method static UserPresenceResolver<Collection<int, UserPresence>> & CollectionResolver<UserPresence> manyById(string ...$ids)
 * @method static UserPresenceResolver<LengthAwarePaginator<int, UserPresence>> & PaginatorResolver<UserPresence> pageById(RecordPage $page, string ...$ids)
 * @method static ScopedRecordSelection<UserPresence, UserPresenceResolver<UserPresence> & RecordResolver<UserPresence>, UserPresenceResolver<Option<UserPresence>> & OptionResolver<UserPresence>, UserPresenceResolver<Collection<int, UserPresence>> & CollectionResolver<UserPresence>, UserPresenceResolver<LengthAwarePaginator<int, UserPresence>> & PaginatorResolver<UserPresence>> forUser(string $userId)
 * @method static UserPresenceResolver<int> countFreshAmong(CarbonImmutable $observedAt, PresenceWindow $window, list<string> $ids)
 */
class UserPresenceResolver extends ModelResolver implements SubjectResolver
{
    /**
     * @use UserPresenceResolverMakers<T>
     */
    use UserPresenceResolverMakers;

    /**
     * The user's presence, locked until the transaction ends.
     *
     * @return ScopedRecordSelection<UserPresence, UserPresenceResolver<UserPresence> & RecordResolver<UserPresence>, UserPresenceResolver<Option<UserPresence>> & OptionResolver<UserPresence>, UserPresenceResolver<Collection<int, UserPresence>> & CollectionResolver<UserPresence>, UserPresenceResolver<LengthAwarePaginator<int, UserPresence>> & PaginatorResolver<UserPresence>>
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
