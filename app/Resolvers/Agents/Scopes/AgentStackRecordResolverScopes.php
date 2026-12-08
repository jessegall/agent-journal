<?php

declare(strict_types=1);

namespace App\Resolvers\Agents\Scopes;

use App\Actors\ActorReference;
use App\Agents\Enums\StackStatus;
use App\Models\Support\JournalBuilder;
use App\States\Data\StackTarget;
use App\Support\Resolver\InputProxy;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;
use Closure;

/**
 * The scopes of AgentStackRecordResolver by name, written by tools/refactoring/resolver-scopes.php.
 */
trait AgentStackRecordResolverScopes
{
    public const Closure HISTORY_OF = self::scopeHistoryOf(...);

    public const Closure FOR_TARGET = self::scopeForTarget(...);

    public const Closure TICKING_OPEN = self::scopeTickingOpen(...);

    public const Closure RUNNING_OPEN = self::scopeRunningOpen(...);

    public const Closure ACROSS_EVERY_AGENT = self::scopeAcrossEveryAgent(...);

    public const Closure PRUNABLE_BEFORE = self::scopePrunableBefore(...);

    public const Closure AUTHORIZED_FOR = self::scopeAuthorizedFor(...);

    public const Closure OF_AGENT_OUTSIDE_SESSION = self::scopeOfAgentOutsideSession(...);

    public const Closure IN_STATUS = self::scopeInStatus(...);

    public const Closure LAST_CLOSED_FIRST = self::scopeLastClosedFirst(...);

    public const Closure OF_SESSIONS = self::scopeOfSessions(...);

    public const Closure IN_SESSION_ORDER = self::scopeInSessionOrder(...);

    public const Closure FROM_KEY = self::scopeFromKey(...);

    public const Closure HELD_FOR_OUTER_HOOK_CALL = self::scopeHeldForOuterHookCall(...);

    public const Closure OLDEST_FIRST = self::scopeOldestFirst(...);

    public const Closure NEWEST_FIRST = self::scopeNewestFirst(...);

    public const Closure CREATED_BEFORE = self::scopeCreatedBefore(...);

    public const Closure CREATED_AFTER = self::scopeCreatedAfter(...);

    public const Closure WITH_ID = self::scopeWithId(...);

    public const Closure UPDATED_SINCE = self::scopeUpdatedSince(...);

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeHistoryOf(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, ActorReference $actor) => $query->historyOf($actor), $input->actor);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeForTarget(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, StackTarget $target) => $query->forTarget($target), $input->target);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeTickingOpen(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->tickingOpen());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeRunningOpen(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->runningOpen());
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
    public static function scopeOfAgentOutsideSession(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, StackTarget $target) => $query->ofAgentOutsideSession($target), $input->target);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeInStatus(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, StackStatus $status) => $query->inStatus($status), $input->status);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeLastClosedFirst(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->lastClosedFirst());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeOfSessions(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array $sessions) => $query->ofSessions($sessions), $input->sessions);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeInSessionOrder(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->inSessionOrder());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeFromKey(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $id) => $query->fromKey($id), $input->id);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeHeldForOuterHookCall(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->heldForOuterHookCall());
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

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeUpdatedSince(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->updatedSince($moment), $input->moment);
    }
}
