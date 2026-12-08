<?php

declare(strict_types=1);

namespace App\Resolvers\Sessions\Scopes;

use App\Models\Support\JournalBuilder;
use App\Support\IdListPage;
use App\Support\Resolver\PropertyTarget;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;
use Closure;

/**
 * The scopes of TurnDispatchResolver by name, written by tools/refactoring/resolver-scopes.php.
 */
trait TurnDispatchResolverScopes
{
    public const Closure NEXT_DUE = self::scopeNextDue(...);

    public const Closure DUE = self::scopeDue(...);

    public const Closure OLDEST_DUE_FIRST = self::scopeOldestDueFirst(...);

    /**
     * Reads claim (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure HELD_BY = self::scopeHeldBy(...);

    public const Closure CLAIMED = self::scopeClaimed(...);

    /**
     * Reads limit (int) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure CLAIMED_BATCH = self::scopeClaimedBatch(...);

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

    public const Closure OLDEST_FIRST = self::scopeOldestFirst(...);

    public const Closure NEWEST_FIRST = self::scopeNewestFirst(...);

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
     * Reads moment (CarbonImmutable) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure UPDATED_SINCE = self::scopeUpdatedSince(...);

    public static function scopeNextDue(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->nextDue());
    }

    public static function scopeDue(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->due());
    }

    public static function scopeOldestDueFirst(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->oldestDueFirst());
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeHeldBy(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $claim) => $query->heldBy($claim), $input->claim);
    }

    public static function scopeClaimed(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->claimed());
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeClaimedBatch(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, int $limit) => $query->claimedBatch($limit), $input->limit);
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

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeUpdatedSince(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->updatedSince($moment), $input->moment);
    }
}
