<?php

declare(strict_types=1);

namespace App\Resolvers\Notifications;

use App\Access\Models\User;
use App\Actors\ActorReference;
use App\Notifications\Models\NotificationScope;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The NotificationScope records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, NotificationScope>
 *
 * @method NotificationScopeResolver one(string $id)
 * @method NotificationScopeResolver option(string $id)
 * @method NotificationScopeResolver collection(string ...$ids)
 * @method NotificationScopeResolver paginator(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection for(string $key, ActorReference $recipient)
 * @method NotificationScopeResolver userFor(string $id)
 * @method NotificationScopeResolver pendingMarkAllIds()
 * @method NotificationScopeResolver forRecipient(string $key, ActorReference $recipient)
 */
class NotificationScopeResolver extends ModelResolver
{
    /**
     * @return class-string<NotificationScope>
     */
    public static function modelClass(): string
    {
        return NotificationScope::class;
    }

    private const int PENDING_MARK_ALL_LIMIT = 100;

    /**
     * The recipient's scope, when it has ever received a notification.
     *
     * @return ScopedRecordSelection<NotificationScope>
     */
    protected static function scopeFor(string $key, ActorReference $recipient): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofRecipient($key, $recipient));
    }

    /**
     * The user a scope belongs to, when its recipient is a user; an agent's scope has no browser to notify.
     *
     * @return NotificationScopeResolver<Option<string>>
     */
    protected static function scopeUserFor(string $id): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readUserFor($query, $id));
    }

    /**
     * @param  JournalBuilder<NotificationScope>  $query
     * @return Option<string>
     */
    private static function readUserFor(JournalBuilder $query, string $id): Option
    {
        $scope = $query->whereKey($id)->ofUsers()->first();

        return Option::fromValue($scope?->recipient_id);
    }

    /**
     * The notification scopes waiting to be marked all read.
     *
     * @return NotificationScopeResolver<list<string>>
     */
    protected static function scopePendingMarkAllIds(): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readPendingMarkAllIds($query));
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
    protected static function scopeForRecipient(string $key, ActorReference $recipient): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readForRecipient($query, $key, $recipient));
    }

    /**
     * @param  JournalBuilder<NotificationScope>  $query
     */
    private static function readForRecipient(
        JournalBuilder $query,
        string $key,
        ActorReference $recipient,
    ): NotificationScope {
        return $query->ofRecipient($key, $recipient)->firstOrFail();
    }
}
