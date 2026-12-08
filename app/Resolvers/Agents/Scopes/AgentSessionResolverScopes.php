<?php

declare(strict_types=1);

namespace App\Resolvers\Agents\Scopes;

use App\Actors\PresenceWindow;
use App\Models\Support\JournalBuilder;
use App\Sessions\Enums\SessionStatus;
use App\Sessions\Support\StartProfileKey;
use App\Support\Resolver\InputProxy;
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

    public const Closure OF_ACCOUNTS = self::scopeOfAccounts(...);

    public const Closure RECENT_OF_EACH_ACCOUNT = self::scopeRecentOfEachAccount(...);

    public const Closure COUNTED_BY_ACCOUNT = self::scopeCountedByAccount(...);

    public const Closure ENDED = self::scopeEnded(...);

    public const Closure HOLDING_PROJECT = self::scopeHoldingProject(...);

    public const Closure WITH_TAKEN_TURNS = self::scopeWithTakenTurns(...);

    public const Closure WITH_TURN_BOUND_TO = self::scopeWithTurnBoundTo(...);

    public const Closure STAYING = self::scopeStaying(...);

    public const Closure OLDEST_FIRST = self::scopeOldestFirst(...);

    public const Closure IDS = self::scopeIds(...);

    public const Closure LIVE_FOR_AGENT = self::scopeLiveForAgent(...);

    public const Closure RUNNING_FOR = self::scopeRunningFor(...);

    public const Closure FAILED_RECENT_FIRST = self::scopeFailedRecentFirst(...);

    public const Closure RUNNING = self::scopeRunning(...);

    public const Closure PRESENT = self::scopePresent(...);

    public const Closure OF_AGENTS = self::scopeOfAgents(...);

    public const Closure NEWEST_OF_EACH = self::scopeNewestOfEach(...);

    public const Closure FROM_PROFILE_REVISION = self::scopeFromProfileRevision(...);

    public const Closure REVOCATION_BATCH = self::scopeRevocationBatch(...);

    public const Closure WITH_ANY_STATUS = self::scopeWithAnyStatus(...);

    public const Closure OF_AGENT = self::scopeOfAgent(...);

    public const Closure WITH_ANY_ID = self::scopeWithAnyId(...);

    public const Closure WITH_STATUS = self::scopeWithStatus(...);

    public const Closure NEWEST_CREATED_FIRST = self::scopeNewestCreatedFirst(...);

    public const Closure WITH_SESSION_TOKEN_AND_AGENT = self::scopeWithSessionTokenAndAgent(...);

    public const Closure WITH_SESSION_TOKEN = self::scopeWithSessionToken(...);

    public const Closure WITH_AGENT = self::scopeWithAgent(...);

    public const Closure NEVER_HAD_HEARTBEAT = self::scopeNeverHadHeartbeat(...);

    public const Closure HEARTBEAT_AFTER = self::scopeHeartbeatAfter(...);

    public const Closure SHOWED_NO_HEARTBEAT_SINCE = self::scopeShowedNoHeartbeatSince(...);

    public const Closure AGENT_IDS = self::scopeAgentIds(...);

    public const Closure WITH_SESSION_TOKEN_DIGEST = self::scopeWithSessionTokenDigest(...);

    public const Closure HEARTBEAT_MISSING_SINCE = self::scopeHeartbeatMissingSince(...);

    public const Closure NEWEST_FIRST = self::scopeNewestFirst(...);

    public const Closure CREATED_BEFORE = self::scopeCreatedBefore(...);

    public const Closure CREATED_AFTER = self::scopeCreatedAfter(...);

    public const Closure WITH_ID = self::scopeWithId(...);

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

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeOfAccounts(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array $ids) => $query->ofAccounts($ids), $input->ids);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeRecentOfEachAccount(InputProxy $input): ClosureScope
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
     * @param  InputProxy<object>  $input
     */
    public static function scopeHoldingProject(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $projectId) => $query->holdingProject($projectId), $input->projectId);
    }

    public static function scopeWithTakenTurns(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->withTakenTurns());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeWithTurnBoundTo(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $containerId) => $query->withTurnBoundTo($containerId), $input->containerId);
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
     * @param  InputProxy<object>  $input
     */
    public static function scopeLiveForAgent(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $agentId) => $query->liveForAgent($agentId), $input->agentId);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeRunningFor(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $agentId) => $query->runningFor($agentId), $input->agentId);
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
     * @param  InputProxy<object>  $input
     */
    public static function scopePresent(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $observedAt, PresenceWindow $window) => $query->present($observedAt, $window), $input->observedAt, $input->window);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeOfAgents(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array|Builder|Closure $ids) => $query->ofAgents($ids), $input->ids);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeNewestOfEach(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array $ids) => $query->newestOfEach($ids), $input->ids);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeFromProfileRevision(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, StartProfileKey $key, int $revision) => $query->fromProfileRevision($key, $revision), $input->key, $input->revision);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeRevocationBatch(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, StartProfileKey $key, int $revision) => $query->revocationBatch($key, $revision), $input->key, $input->revision);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeWithAnyStatus(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array|Builder|Closure $statuses) => $query->withAnyStatus($statuses), $input->statuses);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeOfAgent(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $agentId) => $query->ofAgent($agentId), $input->agentId);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeWithAnyId(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array|Builder|Closure $ids) => $query->withAnyId($ids), $input->ids);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeWithStatus(InputProxy $input): ClosureScope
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
     * @param  InputProxy<object>  $input
     */
    public static function scopeHeartbeatAfter(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->heartbeatAfter($moment), $input->moment);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeShowedNoHeartbeatSince(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $cutoff) => $query->showedNoHeartbeatSince($cutoff), $input->cutoff);
    }

    public static function scopeAgentIds(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->agentIds());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeWithSessionTokenDigest(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $digest) => $query->withSessionTokenDigest($digest), $input->digest);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeHeartbeatMissingSince(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $cutoff) => $query->heartbeatMissingSince($cutoff), $input->cutoff);
    }

    public static function scopeNewestFirst(): ClosureScope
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
