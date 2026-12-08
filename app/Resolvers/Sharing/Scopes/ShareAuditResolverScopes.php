<?php

declare(strict_types=1);

namespace App\Resolvers\Sharing\Scopes;

use App\Models\Support\JournalBuilder;
use App\Sharing\Models\Share;
use App\Support\IdListPage;
use App\Support\Resolver\PropertyTarget;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;
use Closure;

/**
 * The scopes of ShareAuditResolver by name, written by tools/refactoring/resolver-scopes.php.
 */
trait ShareAuditResolverScopes
{
    /**
     * Reads share (Share) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure OF_SHARE = self::scopeOfShare(...);

    /**
     * Reads id (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure OLDER_THAN = self::scopeOlderThan(...);

    /**
     * Reads after (string|null) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure OLDER_THAN_WHEN_NAMED = self::scopeOlderThanWhenNamed(...);

    public const Closure PRUNE_BATCH = self::scopePruneBatch(...);

    /**
     * Reads now (CarbonImmutable) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure PAST_RETENTION_AT = self::scopePastRetentionAt(...);

    /**
     * Reads reads (array), readCutoff (CarbonImmutable) and endedLongAgo (JournalBuilder) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure EXPIRED_RECORDS = self::scopeExpiredRecords(...);

    public const Closure OLDEST_FIRST = self::scopeOldestFirst(...);

    public const Closure NEWEST_FIRST = self::scopeNewestFirst(...);

    /**
     * Reads moment (CarbonImmutable) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure CREATED_BEFORE = self::scopeCreatedBefore(...);

    /**
     * Reads moment (CarbonImmutable) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure CREATED_AFTER = self::scopeCreatedAfter(...);

    /**
     * Reads ids (array|string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure WITH_ID = self::scopeWithId(...);

    /**
     * Reads page (IdListPage) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure ON_ID_PAGE = self::scopeOnIdPage(...);

    /**
     * Reads limit (int) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure AT_MOST = self::scopeAtMost(...);

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeOfShare(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, Share $share) => $query->ofShare($share), $input->share);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeOlderThan(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $id) => $query->olderThan($id), $input->id);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeOlderThanWhenNamed(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string|null $after = null) => $query->olderThanWhenNamed($after), $input->after);
    }

    public static function scopePruneBatch(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->pruneBatch());
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopePastRetentionAt(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $now) => $query->pastRetentionAt($now), $input->now);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeExpiredRecords(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array $reads, CarbonImmutable $readCutoff, JournalBuilder $endedLongAgo) => $query->expiredRecords($reads, $readCutoff, $endedLongAgo), $input->reads, $input->readCutoff, $input->endedLongAgo);
    }

    public static function scopeOldestFirst(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->oldestFirst());
    }

    public static function scopeNewestFirst(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->newestFirst());
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeCreatedBefore(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->createdBefore($moment), $input->moment);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeCreatedAfter(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->createdAfter($moment), $input->moment);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeWithId(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array|string $ids) => $query->withId($ids), $input->ids);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeOnIdPage(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, IdListPage $page) => $query->onIdPage($page), $input->page);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeAtMost(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, int $limit) => $query->atMost($limit), $input->limit);
    }
}
