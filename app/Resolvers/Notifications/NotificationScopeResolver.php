<?php

declare(strict_types=1);

namespace App\Resolvers\Notifications;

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

    /**
     * The recipient's scope, when it has ever received a notification.
     *
     * @return ScopedRecords<NotificationScope, NotificationScopeResolver<NotificationScope> & RecordResolver<NotificationScope>, NotificationScopeResolver<Option<NotificationScope>> & OptionResolver<NotificationScope>, NotificationScopeResolver<Collection<int, NotificationScope>> & CollectionResolver<NotificationScope>, NotificationScopeResolver<LengthAwarePaginator<int, NotificationScope>> & PaginatorResolver<NotificationScope>>
     */
    protected static function scopeFor(string $key, ActorReference $recipient): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofRecipient($key, $recipient));
    }
}
