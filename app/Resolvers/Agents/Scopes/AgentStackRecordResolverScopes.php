<?php

declare(strict_types=1);

namespace App\Resolvers\Agents\Scopes;

use App\Actors\ActorReference;
use App\Agents\Enums\StackStatus;
use App\Models\Support\JournalBuilder;
use App\States\Data\StackTarget;
use App\Support\IdListPage;
use App\Support\Resolver\PropertyTarget;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;
use Closure;

/**
 * The scopes of AgentStackRecordResolver by name, written by tools/refactoring/resolver-scopes.php.
 */
trait AgentStackRecordResolverScopes
{
    /**
     * Reads actor (ActorReference) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure HISTORY_OF = self::scopeHistoryOf(...);

    /**
     * Reads target (StackTarget) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure FOR_TARGET = self::scopeForTarget(...);

    public const Closure TICKING_OPEN = self::scopeTickingOpen(...);

    public const Closure RUNNING_OPEN = self::scopeRunningOpen(...);

    /**
     * Reads typeKeys (array) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure RUNNING_HOLDING_ANY_OF = self::scopeRunningHoldingAnyOf(...);

    public const Closure ACROSS_EVERY_AGENT = self::scopeAcrossEveryAgent(...);

    /**
     * Reads cutoff (CarbonImmutable) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure PRUNABLE_BEFORE = self::scopePrunableBefore(...);

    /**
     * Reads target (StackTarget) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure AUTHORIZED_FOR = self::scopeAuthorizedFor(...);

    /**
     * Reads target (StackTarget) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure OF_AGENT_OUTSIDE_SESSION = self::scopeOfAgentOutsideSession(...);

    /**
     * Reads status (StackStatus) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure IN_STATUS = self::scopeInStatus(...);

    public const Closure LAST_CLOSED_FIRST = self::scopeLastClosedFirst(...);

    /**
     * Reads sessions (array) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure OF_SESSIONS = self::scopeOfSessions(...);

    public const Closure IN_SESSION_ORDER = self::scopeInSessionOrder(...);

    /**
     * Reads id (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure FROM_KEY = self::scopeFromKey(...);

    public const Closure HELD_FOR_OUTER_HOOK_CALL = self::scopeHeldForOuterHookCall(...);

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
     * Reads moment (CarbonImmutable) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure UPDATED_SINCE = self::scopeUpdatedSince(...);

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeHistoryOf(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, ActorReference $actor) => $query->historyOf($actor), $input->actor);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeForTarget(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, StackTarget $target) => $query->forTarget($target), $input->target);
    }

    public static function scopeTickingOpen(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->tickingOpen());
    }

    public static function scopeRunningOpen(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->runningOpen());
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeRunningHoldingAnyOf(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array $typeKeys) => $query->runningHoldingAnyOf($typeKeys), $input->typeKeys);
    }

    public static function scopeAcrossEveryAgent(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->acrossEveryAgent());
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopePrunableBefore(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $cutoff) => $query->prunableBefore($cutoff), $input->cutoff);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeAuthorizedFor(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, StackTarget $target) => $query->authorizedFor($target), $input->target);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeOfAgentOutsideSession(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, StackTarget $target) => $query->ofAgentOutsideSession($target), $input->target);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeInStatus(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, StackStatus $status) => $query->inStatus($status), $input->status);
    }

    public static function scopeLastClosedFirst(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->lastClosedFirst());
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeOfSessions(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array $sessions) => $query->ofSessions($sessions), $input->sessions);
    }

    public static function scopeInSessionOrder(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->inSessionOrder());
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeFromKey(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $id) => $query->fromKey($id), $input->id);
    }

    public static function scopeHeldForOuterHookCall(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->heldForOuterHookCall());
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

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeUpdatedSince(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->updatedSince($moment), $input->moment);
    }
}
