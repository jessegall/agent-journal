<?php

declare(strict_types=1);

namespace App\Resolvers\Sharing\Scopes;

use App\Models\Support\JournalBuilder;
use App\Sharing\Models\Share;
use App\Support\Resolver\InputProxy;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;
use Closure;

/**
 * The scopes of ShareAuditResolver by name, written by tools/refactoring/resolver-scopes.php.
 */
trait ShareAuditResolverScopes
{
    public const Closure OF_SHARE = self::scopeOfShare(...);

    public const Closure OLDER_THAN = self::scopeOlderThan(...);

    public const Closure OLDER_THAN_WHEN_NAMED = self::scopeOlderThanWhenNamed(...);

    public const Closure PRUNE_BATCH = self::scopePruneBatch(...);

    public const Closure PAST_RETENTION_AT = self::scopePastRetentionAt(...);

    public const Closure EXPIRED_RECORDS = self::scopeExpiredRecords(...);

    public const Closure OLDEST_FIRST = self::scopeOldestFirst(...);

    public const Closure NEWEST_FIRST = self::scopeNewestFirst(...);

    public const Closure CREATED_BEFORE = self::scopeCreatedBefore(...);

    public const Closure CREATED_AFTER = self::scopeCreatedAfter(...);

    public const Closure WITH_ID = self::scopeWithId(...);

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeOfShare(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, Share $share) => $query->ofShare($share), $input->share);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeOlderThan(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $id) => $query->olderThan($id), $input->id);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeOlderThanWhenNamed(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string|null $after) => $query->olderThanWhenNamed($after), $input->after);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopePruneBatch(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->pruneBatch());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopePastRetentionAt(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $now) => $query->pastRetentionAt($now), $input->now);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeExpiredRecords(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array $reads, CarbonImmutable $readCutoff, JournalBuilder $endedLongAgo) => $query->expiredRecords($reads, $readCutoff, $endedLongAgo), $input->reads, $input->readCutoff, $input->endedLongAgo);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeOldestFirst(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->oldestFirst());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeNewestFirst(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->newestFirst());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeCreatedBefore(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->createdBefore($moment), $input->moment);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeCreatedAfter(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->createdAfter($moment), $input->moment);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeWithId(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array|string $ids) => $query->withId($ids), $input->ids);
    }
}
