<?php

declare(strict_types=1);

namespace App\Resolvers\Notifications;

use App\Models\Support\JournalBuilder;
use App\Notifications\Models\NotificationScope;
use App\Resolvers\Notifications\Concerns\NotificationScopeResolverIdeSupport;
use App\Resolvers\Notifications\Scopes\NotificationScopeResolverScopes;
use App\Support\Resolver\ModelResolver;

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
    use NotificationScopeResolverIdeSupport;
    use NotificationScopeResolverScopes;

    private const int PENDING_MARK_ALL_LIMIT = 100;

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
