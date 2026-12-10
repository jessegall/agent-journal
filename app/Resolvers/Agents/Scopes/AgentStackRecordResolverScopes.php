<?php

declare(strict_types=1);

namespace App\Resolvers\Agents\Scopes;

use App\Actors\ActorReference;
use App\Agents\Enums\StackStatus;
use App\Models\Support\JournalBuilder;
use App\States\Data\StackTarget;
use App\Support\Resolver\PropertyTarget;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;
use Closure;

/**
 * The scopes of AgentStackRecordResolver by name, written by tools/refactoring/resolver-scopes.php.
 *
 * @code-commandments-generated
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

    /**
     * Reads stackId (string) and limit (int) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure TICKING_OPEN_BATCH_FROM = self::scopeTickingOpenBatchFrom(...);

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

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeTickingOpenBatchFrom(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $stackId, int $limit) => $query->tickingOpenBatchFrom($stackId, $limit), $input->stackId, $input->limit);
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
        return new ClosureScope(static fn (JournalBuilder $query, array|string ...$ids) => $query->withId($ids), $input->ids);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeUpdatedSince(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->updatedSince($moment), $input->moment);
    }

    public function historyOf(ActorReference $actor): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, ActorReference $actor) => $query->historyOf($actor), $actor));
    }

    public function forTarget(StackTarget $target): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, StackTarget $target) => $query->forTarget($target), $target));
    }

    public function tickingOpenBatchFrom(string $stackId, int $limit): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $stackId, int $limit) => $query->tickingOpenBatchFrom($stackId, $limit), $stackId, $limit));
    }

    public function tickingOpen(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->tickingOpen()));
    }

    public function runningOpen(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->runningOpen()));
    }

    public function runningHoldingAnyOf(array $typeKeys): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, array $typeKeys) => $query->runningHoldingAnyOf($typeKeys), $typeKeys));
    }

    public function prunableBefore(CarbonImmutable $cutoff): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $cutoff) => $query->prunableBefore($cutoff), $cutoff));
    }

    public function authorizedFor(StackTarget $target): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, StackTarget $target) => $query->authorizedFor($target), $target));
    }

    public function ofAgentOutsideSession(StackTarget $target): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, StackTarget $target) => $query->ofAgentOutsideSession($target), $target));
    }

    public function inStatus(StackStatus $status): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, StackStatus $status) => $query->inStatus($status), $status));
    }

    public function lastClosedFirst(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->lastClosedFirst()));
    }

    public function ofSessions(array $sessions): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, array $sessions) => $query->ofSessions($sessions), $sessions));
    }

    public function inSessionOrder(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->inSessionOrder()));
    }

    public function fromKey(string $id): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $id) => $query->fromKey($id), $id));
    }

    public function heldForOuterHookCall(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->heldForOuterHookCall()));
    }

    public function oldestFirst(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->oldestFirst()));
    }

    public function newestFirst(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->newestFirst()));
    }

    public function createdBefore(CarbonImmutable $moment): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->createdBefore($moment), $moment));
    }

    public function createdAfter(CarbonImmutable $moment): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->createdAfter($moment), $moment));
    }

    public function withId(array|string ...$ids): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, array|string ...$ids) => $query->withId($ids), $ids));
    }

    public function updatedSince(CarbonImmutable $moment): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->updatedSince($moment), $moment));
    }
}
