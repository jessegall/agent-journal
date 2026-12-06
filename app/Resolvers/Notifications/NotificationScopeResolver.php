<?php

declare(strict_types=1);

namespace App\Resolvers\Notifications;

use App\Access\Models\User;
use App\Actors\ActorReference;
use App\Notifications\Models\NotificationScope;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Notifications\Generated\NotificationScopeResolverMakers;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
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
 * @implements SubjectResolver<NotificationScope>
 *
 * @method static NotificationScopeResolver<NotificationScope> & RecordResolver<NotificationScope> oneById(string $id)
 * @method static NotificationScopeResolver<Option<NotificationScope>> & OptionResolver<NotificationScope> optionalById(string $id)
 * @method static NotificationScopeResolver<Collection<int, NotificationScope>> & CollectionResolver<NotificationScope> manyById(string ...$ids)
 * @method static NotificationScopeResolver<LengthAwarePaginator<int, NotificationScope>> & PaginatorResolver<NotificationScope> pageById(RecordPage $page, string ...$ids)
 * @method static ScopedRecordSelection<NotificationScope, NotificationScopeResolver<NotificationScope> & RecordResolver<NotificationScope>, NotificationScopeResolver<Option<NotificationScope>> & OptionResolver<NotificationScope>, NotificationScopeResolver<Collection<int, NotificationScope>> & CollectionResolver<NotificationScope>, NotificationScopeResolver<LengthAwarePaginator<int, NotificationScope>> & PaginatorResolver<NotificationScope>> for(string $key, ActorReference $recipient)
 * @method static NotificationScopeResolver<Option<string>> userFor(string $id)
 * @method static NotificationScopeResolver<list<string>> pendingMarkAllIds()
 * @method static NotificationScopeResolver<NotificationScope> forRecipient(string $key, ActorReference $recipient)
 */
class NotificationScopeResolver extends ModelResolver implements SubjectResolver
{
    /**
     * @use NotificationScopeResolverMakers<T>
     */
    use NotificationScopeResolverMakers;

    private const int PENDING_MARK_ALL_LIMIT = 100;

    /**
     * The recipient's scope, when it has ever received a notification.
     *
     * @return ScopedRecordSelection<NotificationScope, NotificationScopeResolver<NotificationScope> & RecordResolver<NotificationScope>, NotificationScopeResolver<Option<NotificationScope>> & OptionResolver<NotificationScope>, NotificationScopeResolver<Collection<int, NotificationScope>> & CollectionResolver<NotificationScope>, NotificationScopeResolver<LengthAwarePaginator<int, NotificationScope>> & PaginatorResolver<NotificationScope>>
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
