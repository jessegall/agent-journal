<?php

declare(strict_types=1);

namespace App\Resolvers\Agents\Scopes;

use App\Actors\PresenceWindow;
use App\Models\Support\JournalBuilder;
use App\Sessions\Enums\SessionStatus;
use App\Sessions\Support\StartProfileKey;
use App\Support\Resolver\PropertyTarget;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Database\Eloquent\Builder;

/**
 * The scopes of AgentSessionResolver by name, written by php tools/refactor resolver-scopes.
 *
 * @code-commandments-generated
 */
trait AgentSessionResolverScopes
{
    public const Closure WITH_RUNNING_DRIVER = self::scopeWithRunningDriver(...);

    public const Closure ONCE_PER_AGENT = self::scopeOncePerAgent(...);

    public const Closure HAVING_UNWATCHED_TURNS = self::scopeHavingUnwatchedTurns(...);

    public const Closure DEPARTING = self::scopeDeparting(...);

    public const Closure DEPARTING_BATCH = self::scopeDepartingBatch(...);

    public const Closure IDLE_DRIVER_BATCH = self::scopeIdleDriverBatch(...);

    public const Closure STOPPING_DRIVER_BATCH = self::scopeStoppingDriverBatch(...);

    /**
     * Reads ids (array|string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure OF_ACCOUNTS = self::scopeOfAccounts(...);

    /**
     * Reads limit (int) and ids (array|string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure RECENT_OF_EACH_ACCOUNT = self::scopeRecentOfEachAccount(...);

    public const Closure COUNTED_BY_ACCOUNT = self::scopeCountedByAccount(...);

    public const Closure ENDED = self::scopeEnded(...);

    /**
     * Reads projectId (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure HOLDING_PROJECT = self::scopeHoldingProject(...);

    public const Closure WITH_TAKEN_TURNS = self::scopeWithTakenTurns(...);

    public const Closure STAYING = self::scopeStaying(...);

    public const Closure OLDEST_FIRST = self::scopeOldestFirst(...);

    public const Closure HOLDING_PASSED_UNCERTIFIED_STOPS = self::scopeHoldingPassedUncertifiedStops(...);

    public const Closure IDS = self::scopeIds(...);

    /**
     * Reads agentId (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure LIVE_FOR_AGENT = self::scopeLiveForAgent(...);

    /**
     * Reads agentId (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure RUNNING_FOR = self::scopeRunningFor(...);

    public const Closure FIRST_RUNNING_BATCH = self::scopeFirstRunningBatch(...);

    /**
     * Reads agentId (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure RUNNING_BATCH_FOR = self::scopeRunningBatchFor(...);

    /**
     * Reads inboxId (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure RUNNING_IN_INBOX = self::scopeRunningInInbox(...);

    /**
     * Reads moment (CarbonImmutable) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure COUNTING_TURNS_SINCE = self::scopeCountingTurnsSince(...);

    public const Closure FAILED_RECENT_FIRST = self::scopeFailedRecentFirst(...);

    public const Closure RUNNING = self::scopeRunning(...);

    /**
     * Reads observedAt (CarbonImmutable) and window (PresenceWindow) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure PRESENT = self::scopePresent(...);

    /**
     * Reads ids (array|Builder|Closure) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure OF_AGENTS = self::scopeOfAgents(...);

    /**
     * Reads ids (array|string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure OF_INBOX_MEMBERS = self::scopeOfInboxMembers(...);

    /**
     * Reads ids (array|string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure NEWEST_OF_EACH = self::scopeNewestOfEach(...);

    /**
     * Reads key (StartProfileKey) and revision (int) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure FROM_START_REVISION = self::scopeFromStartRevision(...);

    /**
     * Reads key (StartProfileKey) and revision (int) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure REVOCATION_BATCH = self::scopeRevocationBatch(...);

    /**
     * Reads statuses (array|Builder|Closure) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure WITH_ANY_STATUS = self::scopeWithAnyStatus(...);

    /**
     * Reads agentId (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure OF_AGENT = self::scopeOfAgent(...);

    /**
     * Reads agentId (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure HISTORY_OF = self::scopeHistoryOf(...);

    /**
     * Reads ids (array|Builder|Closure) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure WITH_ANY_ID = self::scopeWithAnyId(...);

    /**
     * Reads status (SessionStatus) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure WITH_STATUS = self::scopeWithStatus(...);

    public const Closure NEWEST_CREATED_FIRST = self::scopeNewestCreatedFirst(...);

    public const Closure WITH_SESSION_TOKEN_AND_AGENT = self::scopeWithSessionTokenAndAgent(...);

    public const Closure NEVER_HAD_HEARTBEAT = self::scopeNeverHadHeartbeat(...);

    /**
     * Reads moment (CarbonImmutable) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure HEARTBEAT_AFTER = self::scopeHeartbeatAfter(...);

    /**
     * Reads cutoff (CarbonImmutable) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure SHOWED_NO_HEARTBEAT_SINCE = self::scopeShowedNoHeartbeatSince(...);

    public const Closure AGENT_IDS = self::scopeAgentIds(...);

    /**
     * Reads digest (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure WITH_SESSION_TOKEN_DIGEST = self::scopeWithSessionTokenDigest(...);

    /**
     * Reads cutoff (CarbonImmutable) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure HEARTBEAT_MISSING_SINCE = self::scopeHeartbeatMissingSince(...);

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

    public static function scopeWithRunningDriver(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->withRunningDriver());
    }

    public static function scopeOncePerAgent(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->oncePerAgent());
    }

    public static function scopeHavingUnwatchedTurns(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->havingUnwatchedTurns());
    }

    public static function scopeDeparting(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->departing());
    }

    public static function scopeDepartingBatch(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->departingBatch());
    }

    public static function scopeIdleDriverBatch(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->idleDriverBatch());
    }

    public static function scopeStoppingDriverBatch(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->stoppingDriverBatch());
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeOfAccounts(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array|string ...$ids) => $query->ofAccounts($ids), $input->ids);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeRecentOfEachAccount(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, int $limit, array|string ...$ids) => $query->recentOfEachAccount($limit, $ids), $input->limit, $input->ids);
    }

    public static function scopeCountedByAccount(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->countedByAccount());
    }

    public static function scopeEnded(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->ended());
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeHoldingProject(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $projectId) => $query->holdingProject($projectId), $input->projectId);
    }

    public static function scopeWithTakenTurns(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->withTakenTurns());
    }

    public static function scopeStaying(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->staying());
    }

    public static function scopeOldestFirst(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->oldestFirst());
    }

    public static function scopeHoldingPassedUncertifiedStops(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->holdingPassedUncertifiedStops());
    }

    public static function scopeIds(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->ids());
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeLiveForAgent(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $agentId) => $query->liveForAgent($agentId), $input->agentId);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeRunningFor(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $agentId) => $query->runningFor($agentId), $input->agentId);
    }

    public static function scopeFirstRunningBatch(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->firstRunningBatch());
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeRunningBatchFor(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $agentId) => $query->runningBatchFor($agentId), $input->agentId);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeRunningInInbox(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $inboxId) => $query->runningInInbox($inboxId), $input->inboxId);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeCountingTurnsSince(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->countingTurnsSince($moment), $input->moment);
    }

    public static function scopeFailedRecentFirst(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->failedRecentFirst());
    }

    public static function scopeRunning(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->running());
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopePresent(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $observedAt, PresenceWindow $window) => $query->present($observedAt, $window), $input->observedAt, $input->window);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeOfAgents(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array|Builder|Closure $ids) => $query->ofAgents($ids), $input->ids);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeOfInboxMembers(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array|string ...$ids) => $query->ofInboxMembers($ids), $input->ids);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeNewestOfEach(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array|string ...$ids) => $query->newestOfEach($ids), $input->ids);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeFromStartRevision(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, StartProfileKey $key, int $revision) => $query->fromStartRevision($key, $revision), $input->key, $input->revision);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeRevocationBatch(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, StartProfileKey $key, int $revision) => $query->revocationBatch($key, $revision), $input->key, $input->revision);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeWithAnyStatus(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array|Builder|Closure $statuses) => $query->withAnyStatus($statuses), $input->statuses);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeOfAgent(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $agentId) => $query->ofAgent($agentId), $input->agentId);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeHistoryOf(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $agentId) => $query->historyOf($agentId), $input->agentId);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeWithAnyId(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array|Builder|Closure $ids) => $query->withAnyId($ids), $input->ids);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeWithStatus(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, SessionStatus $status) => $query->withStatus($status), $input->status);
    }

    public static function scopeNewestCreatedFirst(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->newestCreatedFirst());
    }

    public static function scopeWithSessionTokenAndAgent(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->withSessionTokenAndAgent());
    }

    public static function scopeNeverHadHeartbeat(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->neverHadHeartbeat());
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeHeartbeatAfter(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->heartbeatAfter($moment), $input->moment);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeShowedNoHeartbeatSince(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $cutoff) => $query->showedNoHeartbeatSince($cutoff), $input->cutoff);
    }

    public static function scopeAgentIds(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->agentIds());
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeWithSessionTokenDigest(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $digest) => $query->withSessionTokenDigest($digest), $input->digest);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeHeartbeatMissingSince(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $cutoff) => $query->heartbeatMissingSince($cutoff), $input->cutoff);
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

    public function withRunningDriver(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->withRunningDriver()));
    }

    public function oncePerAgent(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->oncePerAgent()));
    }

    public function havingUnwatchedTurns(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->havingUnwatchedTurns()));
    }

    public function departing(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->departing()));
    }

    public function departingBatch(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->departingBatch()));
    }

    public function idleDriverBatch(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->idleDriverBatch()));
    }

    public function stoppingDriverBatch(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->stoppingDriverBatch()));
    }

    public function ofAccounts(array|string ...$ids): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, array|string ...$ids) => $query->ofAccounts($ids), $ids));
    }

    public function recentOfEachAccount(int $limit, array|string ...$ids): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, int $limit, array|string ...$ids) => $query->recentOfEachAccount($limit, $ids), $limit, $ids));
    }

    public function countedByAccount(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->countedByAccount()));
    }

    public function ended(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->ended()));
    }

    public function holdingProject(string $projectId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $projectId) => $query->holdingProject($projectId), $projectId));
    }

    public function withTakenTurns(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->withTakenTurns()));
    }

    public function staying(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->staying()));
    }

    public function oldestFirst(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->oldestFirst()));
    }

    public function holdingPassedUncertifiedStops(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->holdingPassedUncertifiedStops()));
    }

    public function ids(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->ids()));
    }

    public function liveForAgent(string $agentId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $agentId) => $query->liveForAgent($agentId), $agentId));
    }

    public function runningFor(string $agentId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $agentId) => $query->runningFor($agentId), $agentId));
    }

    public function firstRunningBatch(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->firstRunningBatch()));
    }

    public function runningBatchFor(string $agentId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $agentId) => $query->runningBatchFor($agentId), $agentId));
    }

    public function runningInInbox(string $inboxId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $inboxId) => $query->runningInInbox($inboxId), $inboxId));
    }

    public function countingTurnsSince(CarbonImmutable $moment): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->countingTurnsSince($moment), $moment));
    }

    public function failedRecentFirst(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->failedRecentFirst()));
    }

    public function present(CarbonImmutable $observedAt, PresenceWindow $window): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $observedAt, PresenceWindow $window) => $query->present($observedAt, $window), $observedAt, $window));
    }

    public function ofAgents(array|Builder|Closure $ids): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, array|Builder|Closure $ids) => $query->ofAgents($ids), $ids));
    }

    public function ofInboxMembers(array|string ...$ids): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, array|string ...$ids) => $query->ofInboxMembers($ids), $ids));
    }

    public function newestOfEach(array|string ...$ids): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, array|string ...$ids) => $query->newestOfEach($ids), $ids));
    }

    public function fromStartRevision(StartProfileKey $key, int $revision): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, StartProfileKey $key, int $revision) => $query->fromStartRevision($key, $revision), $key, $revision));
    }

    public function revocationBatch(StartProfileKey $key, int $revision): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, StartProfileKey $key, int $revision) => $query->revocationBatch($key, $revision), $key, $revision));
    }

    public function withAnyStatus(array|Builder|Closure $statuses): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, array|Builder|Closure $statuses) => $query->withAnyStatus($statuses), $statuses));
    }

    public function ofAgent(string $agentId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $agentId) => $query->ofAgent($agentId), $agentId));
    }

    public function historyOf(string $agentId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $agentId) => $query->historyOf($agentId), $agentId));
    }

    public function withAnyId(array|Builder|Closure $ids): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, array|Builder|Closure $ids) => $query->withAnyId($ids), $ids));
    }

    public function withStatus(SessionStatus $status): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, SessionStatus $status) => $query->withStatus($status), $status));
    }

    public function newestCreatedFirst(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->newestCreatedFirst()));
    }

    public function withSessionTokenAndAgent(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->withSessionTokenAndAgent()));
    }

    public function neverHadHeartbeat(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->neverHadHeartbeat()));
    }

    public function heartbeatAfter(CarbonImmutable $moment): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->heartbeatAfter($moment), $moment));
    }

    public function showedNoHeartbeatSince(CarbonImmutable $cutoff): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $cutoff) => $query->showedNoHeartbeatSince($cutoff), $cutoff));
    }

    public function agentIds(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->agentIds()));
    }

    public function withSessionTokenDigest(string $digest): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $digest) => $query->withSessionTokenDigest($digest), $digest));
    }

    public function heartbeatMissingSince(CarbonImmutable $cutoff): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $cutoff) => $query->heartbeatMissingSince($cutoff), $cutoff));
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

    public function ofSkillGeneration(string $skillGenerationId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $skillGenerationId) => $query->whereRelatedKey('skillGeneration', $skillGenerationId), $skillGenerationId));
    }
}
