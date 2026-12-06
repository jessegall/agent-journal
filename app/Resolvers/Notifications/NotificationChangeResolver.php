<?php

declare(strict_types=1);

namespace App\Resolvers\Notifications;

use App\Notifications\Models\NotificationChange;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The NotificationChange records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, NotificationChange>
 *
 * @method NotificationChangeResolver one(string $id)
 * @method NotificationChangeResolver option(string $id)
 * @method NotificationChangeResolver collection(string ...$ids)
 * @method NotificationChangeResolver paginator(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection between(string $scopeId, int $afterVersion, int $throughVersion, int $limit)
 * @method NotificationChangeResolver oldestVersionFor(string $scopeId)
 */
class NotificationChangeResolver extends ModelResolver
{
    /**
     * @return class-string<NotificationChange>
     */
    public static function modelClass(): string
    {
        return NotificationChange::class;
    }

    /**
     * The scope's changes after one version up to another, oldest first, at most the limit.
     *
     * @return ScopedRecordSelection<NotificationChange>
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
