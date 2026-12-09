<?php

declare(strict_types=1);

namespace App\Resolvers\Accounts\Scopes;

use App\Accounts\Enums\SignInMethod;
use App\Drivers\DriverKey;
use App\Models\Support\JournalBuilder;
use App\Support\Resolver\PropertyTarget;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;
use Closure;

/**
 * The scopes of SignInAttemptResolver by name, written by tools/refactoring/resolver-scopes.php.
 *
 * @code-commandments-generated
 */
trait SignInAttemptResolverScopes
{
    /**
     * Reads accountId (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure OF_ACCOUNT = self::scopeOfAccount(...);

    /**
     * Reads before (CarbonImmutable) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure LAST_SEEN_BEFORE = self::scopeLastSeenBefore(...);

    public const Closure NEEDS_CLEANUP = self::scopeNeedsCleanup(...);

    public const Closure ORPHANED_GENERATION = self::scopeOrphanedGeneration(...);

    public const Closure OLDEST_FIRST = self::scopeOldestFirst(...);

    public const Closure LIVE = self::scopeLive(...);

    /**
     * Reads limit (int) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure UNWATCHED = self::scopeUnwatched(...);

    /**
     * Reads driver (DriverKey) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure LIVE_OF_DRIVER = self::scopeLiveOfDriver(...);

    /**
     * Reads driver (DriverKey), method (SignInMethod) and accountId (string|null) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure OF_SIGN_IN = self::scopeOfSignIn(...);

    public const Closure SHOWN_NOW = self::scopeShownNow(...);

    /**
     * Reads now (CarbonImmutable) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure SHOWN = self::scopeShown(...);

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
     * Reads moment (CarbonImmutable) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure UPDATED_SINCE = self::scopeUpdatedSince(...);

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeOfAccount(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $accountId) => $query->ofAccount($accountId), $input->accountId);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeLastSeenBefore(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $before) => $query->lastSeenBefore($before), $input->before);
    }

    public static function scopeNeedsCleanup(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->needsCleanup());
    }

    public static function scopeOrphanedGeneration(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->orphanedGeneration());
    }

    public static function scopeOldestFirst(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->oldestFirst());
    }

    public static function scopeLive(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->live());
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeUnwatched(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, int $limit) => $query->unwatched($limit), $input->limit);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeLiveOfDriver(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, DriverKey $driver) => $query->liveOfDriver($driver), $input->driver);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeOfSignIn(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, DriverKey $driver, SignInMethod $method, string|null $accountId = null) => $query->ofSignIn($driver, $method, $accountId), $input->driver, $input->method, $input->accountId);
    }

    public static function scopeShownNow(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->shownNow());
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeShown(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $now) => $query->shown($now), $input->now);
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
        return new ClosureScope(static fn (JournalBuilder $query, array|string ...$ids) => $query->withId($ids), $input->ids);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeUpdatedSince(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->updatedSince($moment), $input->moment);
    }
}
