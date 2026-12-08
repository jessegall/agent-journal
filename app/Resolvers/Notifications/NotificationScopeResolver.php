<?php

declare(strict_types=1);

namespace App\Resolvers\Notifications;

use App\Access\Models\User;
use App\Actors\ActorReference;
use App\Models\Support\JournalBuilder;
use App\Notifications\Models\NotificationScope;
use App\Resolvers\Notifications\Scopes\NotificationScopeResolverScopes;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\ModelResolver;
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
 */
class NotificationScopeResolver extends ModelResolver
{
    use NotificationScopeResolverScopes;

    /**
     * @return class-string<NotificationScope>
     */
    public static function modelClass(): string
    {
        return NotificationScope::class;
    }

    /**
     * The NotificationScope of the id; a missing one is refused by name.
     *
     * @return NotificationScopeResolver<NotificationScope>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The NotificationScope of the id, or none.
     *
     * @return NotificationScopeResolver<Option<NotificationScope>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every NotificationScope of the ids, in key order; a missing one is refused by name.
     *
     * @return NotificationScopeResolver<Collection<int, NotificationScope>>
     */
    public static function collection(string ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    private const int PENDING_MARK_ALL_LIMIT = 100;

    /**
     * The recipient's scope, when it has ever received a notification.
     *
     * @return ScopedRecordSelection<NotificationScope>
     */
    public static function for(string $key, ActorReference $recipient): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofRecipient($key, $recipient));
    }

    /**
     * The user a scope belongs to, when its recipient is a user; an agent's scope has no browser to notify.
     *
     * @return NotificationScopeResolver<Option<string>>
     */
    public static function userFor(string $id): self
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
    public static function pendingMarkAllIds(): self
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
}
