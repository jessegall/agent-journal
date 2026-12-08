<?php

declare(strict_types=1);

namespace App\Resolvers\Drivers\Scopes;

use App\Models\Support\JournalBuilder;
use App\States\Data\StackTarget;
use App\Support\Resolver\InputProxy;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;
use Closure;

/**
 * The scopes of HookCallResolver by name, written by tools/refactoring/resolver-scopes.php.
 */
trait HookCallResolverScopes
{
    public const Closure FOR_HOOK_ID = self::scopeForHookId(...);

    public const Closure ACROSS_EVERY_AGENT = self::scopeAcrossEveryAgent(...);

    public const Closure FOR_SESSION = self::scopeForSession(...);

    public const Closure PRUNABLE_BEFORE = self::scopePrunableBefore(...);

    public const Closure AUTHORIZED_FOR = self::scopeAuthorizedFor(...);

    public const Closure CREATED_BEFORE = self::scopeCreatedBefore(...);

    public const Closure CREATED_AFTER = self::scopeCreatedAfter(...);

    public const Closure OLDEST_FIRST = self::scopeOldestFirst(...);

    public const Closure NEWEST_FIRST = self::scopeNewestFirst(...);

    public const Closure WITH_ID = self::scopeWithId(...);

    public const Closure UPDATED_SINCE = self::scopeUpdatedSince(...);

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeForHookId(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $hookId) => $query->forHookId($hookId), $input->hookId);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeAcrossEveryAgent(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->acrossEveryAgent());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeForSession(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $sessionId) => $query->forSession($sessionId), $input->sessionId);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopePrunableBefore(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $cutoff) => $query->prunableBefore($cutoff), $input->cutoff);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeAuthorizedFor(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, StackTarget $target) => $query->authorizedFor($target), $input->target);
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
