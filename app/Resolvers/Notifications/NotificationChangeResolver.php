<?php

declare(strict_types=1);

namespace App\Resolvers\Notifications;

use App\Notifications\Models\NotificationChange;
use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Resolvers\Notifications\Generated\NotificationChangeResolverMakers;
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
 * The NotificationChange records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in NotificationChangeResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<NotificationChange>
 *
 * @method static ScopedRecords<NotificationChange, NotificationChangeResolver<NotificationChange> & RecordResolver<NotificationChange>, NotificationChangeResolver<Option<NotificationChange>> & OptionResolver<NotificationChange>, NotificationChangeResolver<Collection<int, NotificationChange>> & CollectionResolver<NotificationChange>, NotificationChangeResolver<LengthAwarePaginator<int, NotificationChange>> & PaginatorResolver<NotificationChange>> between(string $scopeId, int $afterVersion, int $throughVersion, int $limit)
 */
class NotificationChangeResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use NotificationChangeResolverMakers<T>
     */
    use NotificationChangeResolverMakers;

    /**
     * The scope's changes after one version up to another, oldest first, at most the limit.
     *
     * @return ScopedRecords<NotificationChange, NotificationChangeResolver<NotificationChange> & RecordResolver<NotificationChange>, NotificationChangeResolver<Option<NotificationChange>> & OptionResolver<NotificationChange>, NotificationChangeResolver<Collection<int, NotificationChange>> & CollectionResolver<NotificationChange>, NotificationChangeResolver<LengthAwarePaginator<int, NotificationChange>> & PaginatorResolver<NotificationChange>>
     */
    protected static function scopeBetween(string $scopeId, int $afterVersion, int $throughVersion, int $limit): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->ofScope($scopeId)
            ->versionedBetween($afterVersion, $throughVersion)
            ->inVersionOrder()
            ->limit($limit));
    }
}
