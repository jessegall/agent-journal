<?php

declare(strict_types=1);

namespace App\Resolvers\Notifications;

use App\Notifications\Models\NotificationChange;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Notifications\Generated\NotificationChangeResolverMakers;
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
 * The NotificationChange records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in NotificationChangeResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements SubjectResolver<NotificationChange>
 *
 * @method static NotificationChangeResolver<NotificationChange> & RecordResolver<NotificationChange> oneById(string $id)
 * @method static NotificationChangeResolver<Option<NotificationChange>> & OptionResolver<NotificationChange> optionalById(string $id)
 * @method static NotificationChangeResolver<Collection<int, NotificationChange>> & CollectionResolver<NotificationChange> manyById(string ...$ids)
 * @method static NotificationChangeResolver<LengthAwarePaginator<int, NotificationChange>> & PaginatorResolver<NotificationChange> pageById(RecordPage $page, string ...$ids)
 * @method static ScopedRecordSelection<NotificationChange, NotificationChangeResolver<NotificationChange> & RecordResolver<NotificationChange>, NotificationChangeResolver<Option<NotificationChange>> & OptionResolver<NotificationChange>, NotificationChangeResolver<Collection<int, NotificationChange>> & CollectionResolver<NotificationChange>, NotificationChangeResolver<LengthAwarePaginator<int, NotificationChange>> & PaginatorResolver<NotificationChange>> between(string $scopeId, int $afterVersion, int $throughVersion, int $limit)
 * @method static NotificationChangeResolver<Option<int>> oldestVersionFor(string $scopeId)
 */
class NotificationChangeResolver extends ModelResolver implements SubjectResolver
{
    /**
     * @use NotificationChangeResolverMakers<T>
     */
    use NotificationChangeResolverMakers;

    /**
     * The scope's changes after one version up to another, oldest first, at most the limit.
     *
     * @return ScopedRecordSelection<NotificationChange, NotificationChangeResolver<NotificationChange> & RecordResolver<NotificationChange>, NotificationChangeResolver<Option<NotificationChange>> & OptionResolver<NotificationChange>, NotificationChangeResolver<Collection<int, NotificationChange>> & CollectionResolver<NotificationChange>, NotificationChangeResolver<LengthAwarePaginator<int, NotificationChange>> & PaginatorResolver<NotificationChange>>
     */
    protected static function scopeBetween(
        string $scopeId,
        int $afterVersion,
        int $throughVersion,
        int $limit,
    ): ScopedRecordSelection {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->ofScope($scopeId)
            ->versionedBetween($afterVersion, $throughVersion)
            ->inVersionOrder()
            ->limit($limit));
    }

    /**
     * The oldest version the scope still keeps a change of, when it keeps any.
     *
     * @return NotificationChangeResolver<Option<int>>
     */
    protected static function scopeOldestVersionFor(string $scopeId): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readOldestVersionFor($query, $scopeId));
    }

    /**
     * @param  JournalBuilder<NotificationChange>  $query
     * @return Option<int>
     */
    private static function readOldestVersionFor(JournalBuilder $query, string $scopeId): Option
    {
        $version = $query->ofScope($scopeId)->min('version');

        return Option::fromValue($version === null ? null : (int) $version);
    }
}
