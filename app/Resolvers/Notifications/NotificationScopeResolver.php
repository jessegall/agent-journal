<?php

declare(strict_types=1);

namespace App\Resolvers\Notifications;

use App\Access\Models\User;
use App\Actors\ActorReference;
use App\Notifications\Models\NotificationScope;
use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Resolvers\Notifications\Generated\NotificationScopeResolverMakers;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\CollectionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\OptionResolver;
use App\Support\Resolver\PaginatorResolver;
use App\Support\Resolver\RecordResolver;
use App\Support\Resolver\ScopedRecords;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The NotificationScope records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in NotificationScopeResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<NotificationScope>
 *
 * @method static ScopedRecords<NotificationScope, NotificationScopeResolver<NotificationScope> & RecordResolver<NotificationScope>, NotificationScopeResolver<Option<NotificationScope>> & OptionResolver<NotificationScope>, NotificationScopeResolver<Collection<int, NotificationScope>> & CollectionResolver<NotificationScope>, NotificationScopeResolver<LengthAwarePaginator<int, NotificationScope>> & PaginatorResolver<NotificationScope>> for(string $key, ActorReference $recipient)
 */
class NotificationScopeResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use NotificationScopeResolverMakers<T>
     */
    use NotificationScopeResolverMakers;

    private const int PENDING_MARK_ALL_LIMIT = 100;

    /**
     * The recipient's scope, when it has ever received a notification.
     *
     * @return ScopedRecords<NotificationScope, NotificationScopeResolver<NotificationScope> & RecordResolver<NotificationScope>, NotificationScopeResolver<Option<NotificationScope>> & OptionResolver<NotificationScope>, NotificationScopeResolver<Collection<int, NotificationScope>> & CollectionResolver<NotificationScope>, NotificationScopeResolver<LengthAwarePaginator<int, NotificationScope>> & PaginatorResolver<NotificationScope>>
     */
    protected static function scopeFor(string $key, ActorReference $recipient): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofRecipient($key, $recipient));
    }

    /**
     * The user a scope belongs to, when its recipient is a user; an agent's scope has no browser to notify.
     *
     * @return NotificationScopeResolver<Option<string>>
     */
    public static function userOf(string $id): self
    {
        return new self(static fn (JournalBuilder $query) => self::readUserOf($query, $id));
    }

    /**
     * @param  JournalBuilder<NotificationScope>  $query
     * @return Option<string>
     */
    private static function readUserOf(JournalBuilder $query, string $id): Option
    {
        $scope = $query->whereKey($id)->ofUsers()->first();

        return Option::fromValue($scope?->recipient_id);
    }

    /**
     * The notification scopes waiting to be marked all read.
     *
     * @return NotificationScopeResolver<list<string>>
     */
    public static function pendingMarkAllIds(): self
    {
        return new self(static fn (JournalBuilder $query) => self::readPendingMarkAllIds($query));
    }

    /**
     * @param  JournalBuilder<NotificationScope>  $query
     * @return list<string>
     */
    private static function readPendingMarkAllIds(JournalBuilder $query): array
    {
        $ids = $query->pendingMarkAll()
            ->limit(self::PENDING_MARK_ALL_LIMIT)
            ->pluck('id');

        return array_values($ids->all());
    }

    /**
     * The recipient's scope under its row lock, for a change of its receipts or its count.
     *
     * @return NotificationScopeResolver<NotificationScope>
     */
    public static function lockedFor(string $key, ActorReference $recipient): self
    {
        return new self(static fn (JournalBuilder $query) => self::readLockedFor($query, $key, $recipient));
    }

    /**
     * @param  JournalBuilder<NotificationScope>  $query
     */
    private static function readLockedFor(
        JournalBuilder $query,
        string $key,
        ActorReference $recipient,
    ): NotificationScope {
        return $query->locked()->ofRecipient($key, $recipient)->firstOrFail();
    }
}
