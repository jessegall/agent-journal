<?php

declare(strict_types=1);

namespace App\Resolvers\Sessions;

use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Resolvers\Sessions\Generated\UserPresenceResolverMakers;
use App\Sessions\Models\UserPresence;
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
 * The UserPresence records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in UserPresenceResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<UserPresence>
 *
 * @method static ScopedRecords<UserPresence, UserPresenceResolver<UserPresence> & RecordResolver<UserPresence>, UserPresenceResolver<Option<UserPresence>> & OptionResolver<UserPresence>, UserPresenceResolver<Collection<int, UserPresence>> & CollectionResolver<UserPresence>, UserPresenceResolver<LengthAwarePaginator<int, UserPresence>> & PaginatorResolver<UserPresence>> ofUser(string $userId)
 */
class UserPresenceResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use UserPresenceResolverMakers<T>
     */
    use UserPresenceResolverMakers;

    /**
     * The user's presence, locked until the transaction ends.
     *
     * @return ScopedRecords<UserPresence, UserPresenceResolver<UserPresence> & RecordResolver<UserPresence>, UserPresenceResolver<Option<UserPresence>> & OptionResolver<UserPresence>, UserPresenceResolver<Collection<int, UserPresence>> & CollectionResolver<UserPresence>, UserPresenceResolver<LengthAwarePaginator<int, UserPresence>> & PaginatorResolver<UserPresence>>
     */
    protected static function scopeOfUser(string $userId): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofUser($userId));
    }
}
