<?php

declare(strict_types=1);

namespace App\Resolvers\Accounts\Scopes;

use App\Accounts\Enums\SignInMethod;
use App\Drivers\DriverKey;
use App\Models\Support\JournalBuilder;
use App\Support\Resolver\InputProxy;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;
use Closure;

/**
 * The scopes of SignInAttemptResolver by name, written by tools/refactoring/resolver-scopes.php.
 */
trait SignInAttemptResolverScopes
{
    public const Closure OF_ACCOUNT = self::scopeOfAccount(...);

    public const Closure LAST_SEEN_BEFORE = self::scopeLastSeenBefore(...);

    public const Closure NEEDS_CLEANUP = self::scopeNeedsCleanup(...);

    public const Closure ORPHANED_GENERATION = self::scopeOrphanedGeneration(...);

    public const Closure OLDEST_FIRST = self::scopeOldestFirst(...);

    public const Closure LIVE = self::scopeLive(...);

    public const Closure OF_SIGN_IN = self::scopeOfSignIn(...);

    public const Closure SHOWN = self::scopeShown(...);

    public const Closure NEWEST_FIRST = self::scopeNewestFirst(...);

    public const Closure CREATED_BEFORE = self::scopeCreatedBefore(...);

    public const Closure CREATED_AFTER = self::scopeCreatedAfter(...);

    public const Closure WITH_ID = self::scopeWithId(...);

    public const Closure UPDATED_SINCE = self::scopeUpdatedSince(...);

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeOfAccount(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $accountId) => $query->ofAccount($accountId), $input->accountId);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeLastSeenBefore(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $before) => $query->lastSeenBefore($before), $input->before);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeNeedsCleanup(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->needsCleanup());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeOrphanedGeneration(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->orphanedGeneration());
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
    public static function scopeLive(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->live());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeOfSignIn(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, DriverKey $driver, SignInMethod $method, string|null $accountId) => $query->ofSignIn($driver, $method, $accountId), $input->driver, $input->method, $input->accountId);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeShown(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $now) => $query->shown($now), $input->now);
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

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeUpdatedSince(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->updatedSince($moment), $input->moment);
    }
}
