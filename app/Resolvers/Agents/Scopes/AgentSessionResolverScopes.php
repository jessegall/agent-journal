<?php

declare(strict_types=1);

namespace App\Resolvers\Agents\Scopes;

use App\Actors\PresenceWindow;
use App\Models\Support\JournalBuilder;
use App\Sessions\Enums\SessionStatus;
use App\Sessions\Support\StartProfileKey;
use App\Support\IdListPage;
use App\Support\Resolver\PropertyTarget;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Database\Eloquent\Builder;

/**
 * The scopes of AgentSessionResolver by name, written by tools/refactoring/resolver-scopes.php.
 */
trait AgentSessionResolverScopes
{
    public const Closure ONCE_PER_AGENT = self::scopeOncePerAgent(...);

    public const Closure WITH_UNWATCHED_TURNS = self::scopeWithUnwatchedTurns(...);

    public const Closure DEPARTING = self::scopeDeparting(...);

    public const Closure DEPARTING_BATCH = self::scopeDepartingBatch(...);

    /**
     * Reads ids (array) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure OF_ACCOUNTS = self::scopeOfAccounts(...);

    /**
     * Reads ids (array) and limit (int) from the handler's input.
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
     * Reads limit (int) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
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
     * Reads ids (array) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure OF_INBOX_MEMBERS = self::scopeOfInboxMembers(...);

    /**
     * Reads ids (array) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure NEWEST_OF_EACH = self::scopeNewestOfEach(...);

    /**
     * Reads key (StartProfileKey) and revision (int) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure FROM_PROFILE_REVISION = self::scopeFromProfileRevision(...);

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

    public const Closure WITH_SESSION_TOKEN = self::scopeWithSessionToken(...);

    public const Closure WITH_AGENT = self::scopeWithAgent(...);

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

    public static function scopeOncePerAgent(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->oncePerAgent());
    }

    public static function scopeWithUnwatchedTurns(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->withUnwatchedTurns());
    }

    public static function scopeDeparting(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->departing());
    }

    public static function scopeDepartingBatch(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->departingBatch());
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeOfAccounts(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array $ids) => $query->ofAccounts($ids), $input->ids);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeRecentOfEachAccount(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array $ids, int $limit) => $query->recentOfEachAccount($ids, $limit), $input->ids, $input->limit);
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
    public static function scopeFailedRecentFirst(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, int $limit) => $query->failedRecentFirst($limit), $input->limit);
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
        return new ClosureScope(static fn (JournalBuilder $query, array $ids) => $query->ofInboxMembers($ids), $input->ids);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeNewestOfEach(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array $ids) => $query->newestOfEach($ids), $input->ids);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeFromProfileRevision(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, StartProfileKey $key, int $revision) => $query->fromProfileRevision($key, $revision), $input->key, $input->revision);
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

    public static function scopeWithSessionToken(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->withSessionToken());
    }

    public static function scopeWithAgent(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->withAgent());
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
