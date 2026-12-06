<?php

declare(strict_types=1);

namespace App\Resolvers\Agents;

use App\Actors\PresenceWindow;
use App\Agents\Models\AgentSession;
use App\Agents\Resources\AgentSessionResource;
use App\Profiles\ProfileKey;
use App\Resolvers\Agents\Generated\AgentSessionResolverMakers;
use App\Resolvers\Contracts\SubjectResolver;
use App\States\Data\StackTarget;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecords;
use Carbon\CarbonImmutable;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The AgentSession records a caller may read: every method reads within them.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements SubjectResolver<AgentSession>
 *
 * @method static AgentSessionResolver<AgentSession> & RecordResolver<AgentSession> oneById(string $id)
 * @method static AgentSessionResolver<Option<AgentSession>> & OptionResolver<AgentSession> optionalById(string $id)
 * @method static AgentSessionResolver<Collection<int, AgentSession>> & CollectionResolver<AgentSession> manyById(string ...$ids)
 * @method static AgentSessionResolver<LengthAwarePaginator<int, AgentSession>> & PaginatorResolver<AgentSession> pageById(RecordPage $page, string ...$ids)
 * @method static ScopedRecords<AgentSession, AgentSessionResolver<AgentSession> & RecordResolver<AgentSession>, AgentSessionResolver<Option<AgentSession>> & OptionResolver<AgentSession>, AgentSessionResolver<Collection<int, AgentSession>> & CollectionResolver<AgentSession>, AgentSessionResolver<LengthAwarePaginator<int, AgentSession>> & PaginatorResolver<AgentSession>> newestSessions(int $limit)
 * @method static ScopedRecords<AgentSession, AgentSessionResolver<AgentSession> & RecordResolver<AgentSession>, AgentSessionResolver<Option<AgentSession>> & OptionResolver<AgentSession>, AgentSessionResolver<Collection<int, AgentSession>> & CollectionResolver<AgentSession>, AgentSessionResolver<LengthAwarePaginator<int, AgentSession>> & PaginatorResolver<AgentSession>> newestSessionsOfAgent(string $agentId, int $limit)
 * @method static ScopedRecords<AgentSession, AgentSessionResolver<AgentSession> & RecordResolver<AgentSession>, AgentSessionResolver<Option<AgentSession>> & OptionResolver<AgentSession>, AgentSessionResolver<Collection<int, AgentSession>> & CollectionResolver<AgentSession>, AgentSessionResolver<LengthAwarePaginator<int, AgentSession>> & PaginatorResolver<AgentSession>> runningFromRevision(ProfileKey $key, int $revision, int $limit)
 * @method static ScopedRecords<AgentSession, AgentSessionResolver<AgentSession> & RecordResolver<AgentSession>, AgentSessionResolver<Option<AgentSession>> & OptionResolver<AgentSession>, AgentSessionResolver<Collection<int, AgentSession>> & CollectionResolver<AgentSession>, AgentSessionResolver<LengthAwarePaginator<int, AgentSession>> & PaginatorResolver<AgentSession>> forUpdate(string $sessionId)
 * @method static ScopedRecords<AgentSession, AgentSessionResolver<AgentSession> & RecordResolver<AgentSession>, AgentSessionResolver<Option<AgentSession>> & OptionResolver<AgentSession>, AgentSessionResolver<Collection<int, AgentSession>> & CollectionResolver<AgentSession>, AgentSessionResolver<LengthAwarePaginator<int, AgentSession>> & PaginatorResolver<AgentSession>> liveOf(string $agentId)
 * @method static ScopedRecords<AgentSession, AgentSessionResolver<AgentSession> & RecordResolver<AgentSession>, AgentSessionResolver<Option<AgentSession>> & OptionResolver<AgentSession>, AgentSessionResolver<Collection<int, AgentSession>> & CollectionResolver<AgentSession>, AgentSessionResolver<LengthAwarePaginator<int, AgentSession>> & PaginatorResolver<AgentSession>> latestOf(string $agentId)
 * @method static AgentSessionResolver<array<string, list<AgentSession>>> recentOfAccounts(list<string> $ids, int $limit)
 * @method static AgentSessionResolver<array<string, int>> runningCountsOf(list<string> $accountIds)
 * @method static AgentSessionResolver<bool> hasEndedWithId(string $id)
 * @method static AgentSessionResolver<bool> isRunningWithId(string $id)
 * @method static AgentSessionResolver<bool> isRunningFor(string $sessionId, string $agentId)
 * @method static AgentSessionResolver<list<string>> departingIds()
 * @method static AgentSessionResolver<list<AgentSession>> historyOf(string $agentId)
 * @method static AgentSessionResolver<AgentSessionResource|null> liveResourceOf(string $agentId)
 * @method static AgentSessionResolver<AgentSession|null> liveSession(string $agentId, string $sessionId)
 * @method static AgentSessionResolver<array<string, AgentSession>> latestOfAgents(array<int, int|string> $ids)
 * @method static AgentSessionResolver<list<string>> runningAgentIds(list<string> $ids)
 * @method static AgentSessionResolver<list<string>> idsOfAgent(string $agentId, int $limit)
 * @method static AgentSessionResolver<AgentSession> lockedForHeartbeat(string $sessionId)
 * @method static AgentSessionResolver<AgentSession> sharedLockFor(string $sessionId)
 * @method static AgentSessionResolver<bool> hasLockedRunningTarget(StackTarget $target)
 * @method static ScopedRecords<AgentSession, AgentSessionResolver<AgentSession> & RecordResolver<AgentSession>, AgentSessionResolver<Option<AgentSession>> & OptionResolver<AgentSession>, AgentSessionResolver<Collection<int, AgentSession>> & CollectionResolver<AgentSession>, AgentSessionResolver<LengthAwarePaginator<int, AgentSession>> & PaginatorResolver<AgentSession>> withTokensOf(string $agentId)
 * @method static AgentSessionResolver<int> presentCount(CarbonImmutable $observedAt, PresenceWindow $window)
 * @method static ScopedRecords<AgentSession, AgentSessionResolver<AgentSession> & RecordResolver<AgentSession>, AgentSessionResolver<Option<AgentSession>> & OptionResolver<AgentSession>, AgentSessionResolver<Collection<int, AgentSession>> & CollectionResolver<AgentSession>, AgentSessionResolver<LengthAwarePaginator<int, AgentSession>> & PaginatorResolver<AgentSession>> runningOfAgents(list<string> $ids)
 * @method static AgentSessionResolver<bool> isAnyRunningOf(list<string> $ids)
 * @method static ScopedRecords<AgentSession, AgentSessionResolver<AgentSession> & RecordResolver<AgentSession>, AgentSessionResolver<Option<AgentSession>> & OptionResolver<AgentSession>, AgentSessionResolver<Collection<int, AgentSession>> & CollectionResolver<AgentSession>, AgentSessionResolver<LengthAwarePaginator<int, AgentSession>> & PaginatorResolver<AgentSession>> failedRecentFirst(int $limit)
 * @method static ScopedRecords<AgentSession, AgentSessionResolver<AgentSession> & RecordResolver<AgentSession>, AgentSessionResolver<Option<AgentSession>> & OptionResolver<AgentSession>, AgentSessionResolver<Collection<int, AgentSession>> & CollectionResolver<AgentSession>, AgentSessionResolver<LengthAwarePaginator<int, AgentSession>> & PaginatorResolver<AgentSession>> withTokenDigest(string $digest)
 * @method static AgentSessionResolver<bool> hasRunningOf(string $agentId)
 * @method static AgentSessionResolver<bool> hasRunningOnAccount(string $accountId)
 * @method static ScopedRecords<AgentSession, AgentSessionResolver<AgentSession> & RecordResolver<AgentSession>, AgentSessionResolver<Option<AgentSession>> & OptionResolver<AgentSession>, AgentSessionResolver<Collection<int, AgentSession>> & CollectionResolver<AgentSession>, AgentSessionResolver<LengthAwarePaginator<int, AgentSession>> & PaginatorResolver<AgentSession>> newestRunningFor(string $agentId)
 * @method static ScopedRecords<AgentSession, AgentSessionResolver<AgentSession> & RecordResolver<AgentSession>, AgentSessionResolver<Option<AgentSession>> & OptionResolver<AgentSession>, AgentSessionResolver<Collection<int, AgentSession>> & CollectionResolver<AgentSession>, AgentSessionResolver<LengthAwarePaginator<int, AgentSession>> & PaginatorResolver<AgentSession>> ofAgentWithId(string $agentId, string $sessionId)
 * @method static AgentSessionResolver<list<string>> runningIdsFor(string $agentId, int $limit)
 */
class AgentSessionResolver extends ModelResolver implements SubjectResolver
{
    /**
     * @use AgentSessionResolverMakers<T>
     */
    use AgentSessionResolverMakers;

    /**
     * The newest sessions of every agent, for a user's status.
     *
     * @return ScopedRecords<AgentSession, AgentSessionResolver<AgentSession> & RecordResolver<AgentSession>, AgentSessionResolver<Option<AgentSession>> & OptionResolver<AgentSession>, AgentSessionResolver<Collection<int, AgentSession>> & CollectionResolver<AgentSession>, AgentSessionResolver<LengthAwarePaginator<int, AgentSession>> & PaginatorResolver<AgentSession>>
     */
    protected static function scopeNewestSessions(int $limit): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->newestFirst()->limit($limit));
    }

    /**
     * The agent's own newest sessions, for the agent's status.
     *
     * @return ScopedRecords<AgentSession, AgentSessionResolver<AgentSession> & RecordResolver<AgentSession>, AgentSessionResolver<Option<AgentSession>> & OptionResolver<AgentSession>, AgentSessionResolver<Collection<int, AgentSession>> & CollectionResolver<AgentSession>, AgentSessionResolver<LengthAwarePaginator<int, AgentSession>> & PaginatorResolver<AgentSession>>
     */
    protected static function scopeNewestSessionsOfAgent(string $agentId, int $limit): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->ofAgents([$agentId])
            ->newestFirst()
            ->limit($limit));
    }

    /**
     * The running sessions started from one profile revision.
     *
     * @return ScopedRecords<AgentSession, AgentSessionResolver<AgentSession> & RecordResolver<AgentSession>, AgentSessionResolver<Option<AgentSession>> & OptionResolver<AgentSession>, AgentSessionResolver<Collection<int, AgentSession>> & CollectionResolver<AgentSession>, AgentSessionResolver<LengthAwarePaginator<int, AgentSession>> & PaginatorResolver<AgentSession>>
     */
    protected static function scopeRunningFromRevision(ProfileKey $key, int $revision, int $limit): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->running()
            ->fromProfileRevision($key, $revision)
            ->limit($limit));
    }

    /**
     * The AgentSession records named forUpdate.
     *
     * @return ScopedRecords<AgentSession, AgentSessionResolver<AgentSession> & RecordResolver<AgentSession>, AgentSessionResolver<Option<AgentSession>> & OptionResolver<AgentSession>, AgentSessionResolver<Collection<int, AgentSession>> & CollectionResolver<AgentSession>, AgentSessionResolver<LengthAwarePaginator<int, AgentSession>> & PaginatorResolver<AgentSession>>
     */
    protected static function scopeForUpdate(string $sessionId): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->whereKey($sessionId));
    }

    /**
     * The agent's most recent running session, or null when none runs.
     *
     * @return ScopedRecords<AgentSession, AgentSessionResolver<AgentSession> & RecordResolver<AgentSession>, AgentSessionResolver<Option<AgentSession>> & OptionResolver<AgentSession>, AgentSessionResolver<Collection<int, AgentSession>> & CollectionResolver<AgentSession>, AgentSessionResolver<LengthAwarePaginator<int, AgentSession>> & PaginatorResolver<AgentSession>>
     */
    protected static function scopeLiveOf(string $agentId): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->runningFor($agentId)->newestFirst());
    }

    /**
     * The agent's most recent session, or null when it never started.
     *
     * @return ScopedRecords<AgentSession, AgentSessionResolver<AgentSession> & RecordResolver<AgentSession>, AgentSessionResolver<Option<AgentSession>> & OptionResolver<AgentSession>, AgentSessionResolver<Collection<int, AgentSession>> & CollectionResolver<AgentSession>, AgentSessionResolver<LengthAwarePaginator<int, AgentSession>> & PaginatorResolver<AgentSession>>
     */
    protected static function scopeLatestOf(string $agentId): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofAgents([$agentId])->newestFirst());
    }

    /**
     * Each account's newest sessions, newest first, by account id; at most the limit per account.
     *
     * @param  list<string>  $ids
     * @return AgentSessionResolver<array<string, list<AgentSession>>>
     */
    protected static function scopeRecentOfAccounts(array $ids, int $limit): self
    {
        return new self(static fn (JournalBuilder $query) => self::readRecentOfAccounts($query, $ids, $limit));
    }

    /**
     * @param  JournalBuilder<AgentSession>  $query
     * @param  list<string>  $ids
     * @return array<string, list<AgentSession>>
     */
    private static function readRecentOfAccounts(JournalBuilder $query, array $ids, int $limit): array
    {
        $recent = [];

        foreach ($query->recentOfEachAccount($ids, $limit)->get() as $session) {
            $recent[$session->account_id][] = $session;
        }

        return $recent;
    }

    /**
     * How many running sessions each account has, by account id; an account with none is left out.
     *
     * @param  list<string>  $accountIds
     * @return AgentSessionResolver<array<string, int>>
     */
    protected static function scopeRunningCountsOf(array $accountIds): self
    {
        return new self(static fn (JournalBuilder $query) => self::readRunningCountsOf($query, $accountIds));
    }

    /**
     * @param  JournalBuilder<AgentSession>  $query
     * @param  list<string>  $accountIds
     * @return array<string, int>
     */
    private static function readRunningCountsOf(JournalBuilder $query, array $accountIds): array
    {
        return $query->running()->ofAccounts($accountIds)->countedByAccount()
            ->pluck('running_count', 'account_id')->map(fn (mixed $count) => (int) $count)->all();
    }

    /**
     * Whether the session of this id has ended.
     *
     * @return AgentSessionResolver<bool>
     */
    protected static function scopeHasEndedWithId(string $id): self
    {
        return new self(static fn (JournalBuilder $query) => self::readHasEndedWithId($query, $id));
    }

    /**
     * @param  JournalBuilder<AgentSession>  $query
     */
    private static function readHasEndedWithId(JournalBuilder $query, string $id): bool
    {
        return $query->whereKey($id)->ended()->exists();
    }

    /**
     * Whether the session of this id still runs.
     *
     * @return AgentSessionResolver<bool>
     */
    protected static function scopeIsRunningWithId(string $id): self
    {
        return new self(static fn (JournalBuilder $query) => self::readIsRunningWithId($query, $id));
    }

    /**
     * @param  JournalBuilder<AgentSession>  $query
     */
    private static function readIsRunningWithId(JournalBuilder $query, string $id): bool
    {
        return $query->whereKey($id)->running()->exists();
    }

    /**
     * Whether the session still runs and is one of this agent's own.
     *
     * @return AgentSessionResolver<bool>
     */
    protected static function scopeIsRunningFor(string $sessionId, string $agentId): self
    {
        return new self(static fn (JournalBuilder $query) => self::readIsRunningFor($query, $sessionId, $agentId));
    }

    /**
     * @param  JournalBuilder<AgentSession>  $query
     */
    private static function readIsRunningFor(JournalBuilder $query, string $sessionId, string $agentId): bool
    {
        return $query->whereKey($sessionId)->running()->ofAgents([$agentId])->exists();
    }

    /**
     * The running sessions asked to depart, at most a hundred.
     *
     * @return AgentSessionResolver<list<string>>
     */
    protected static function scopeDepartingIds(): self
    {
        return new self(static fn (JournalBuilder $query) => self::readDepartingIds($query));
    }

    /**
     * @param  JournalBuilder<AgentSession>  $query
     * @return list<string>
     */
    private static function readDepartingIds(JournalBuilder $query): array
    {
        $ids = $query->running()->departing()->limit(100)->pluck('id');

        return array_values($ids->all());
    }

    /**
     * The agent's sessions, newest first, at most HISTORY_MAXIMUM of them.
     *
     * @return AgentSessionResolver<list<AgentSession>>
     */
    protected static function scopeHistoryOf(string $agentId): self
    {
        return new self(static fn (JournalBuilder $query) => self::readHistoryOf($query, $agentId));
    }

    /**
     * @param  JournalBuilder<AgentSession>  $query
     * @return list<AgentSession>
     */
    private static function readHistoryOf(JournalBuilder $query, string $agentId): array
    {
        $sessions = $query->ofAgent($agentId)->newestFirst()->limit(AgentSession::HISTORY_MAXIMUM)->get()->all();

        return array_values($sessions);
    }

    /**
     * The resource of the agent's newest running session; none when it runs none.
     *
     * @return AgentSessionResolver<AgentSessionResource|null>
     */
    protected static function scopeLiveResourceOf(string $agentId): self
    {
        return new self(static fn (JournalBuilder $query) => self::readLiveResourceOf($query, $agentId));
    }

    /**
     * @param  JournalBuilder<AgentSession>  $query
     */
    private static function readLiveResourceOf(JournalBuilder $query, string $agentId): AgentSessionResource|null
    {
        $session = $query->runningFor($agentId)->newestFirst()->first();

        if ($session === null) {
            return null;
        }

        return $session->asResource();
    }

    /**
     * The agent's most recent running session when it is this session, or null.
     *
     * @return AgentSessionResolver<AgentSession|null>
     */
    protected static function scopeLiveSession(string $agentId, string $sessionId): self
    {
        return new self(static fn (JournalBuilder $query) => self::readLiveSession($query, $agentId, $sessionId));
    }

    /**
     * @param  JournalBuilder<AgentSession>  $query
     */
    private static function readLiveSession(
        JournalBuilder $query,
        string $agentId,
        string $sessionId,
    ): AgentSession|null {
        $live = $query->runningFor($agentId)->newestFirst()->first();

        if ($live?->id === $sessionId) {
            return $live;
        }

        return null;
    }

    /**
     * Each agent's newest session, running or ended, by agent id; an agent that never ran has none.
     *
     * @param  array<int, int|string>  $ids
     * @return AgentSessionResolver<array<string, AgentSession>>
     */
    protected static function scopeLatestOfAgents(array $ids): self
    {
        return new self(static fn (JournalBuilder $query) => self::readLatestOfAgents($query, $ids));
    }

    /**
     * @param  JournalBuilder<AgentSession>  $query
     * @param  array<int, int|string>  $ids
     * @return array<string, AgentSession>
     */
    private static function readLatestOfAgents(JournalBuilder $query, array $ids): array
    {
        return $query->newestOfEach($ids)->limit(count($ids))->get()->keyBy('agent_id')->all();
    }

    /**
     * Which of the agents run a session.
     *
     * @param  list<string>  $ids
     * @return AgentSessionResolver<list<string>>
     */
    protected static function scopeRunningAgentIds(array $ids): self
    {
        return new self(static fn (JournalBuilder $query) => self::readRunningAgentIds($query, $ids));
    }

    /**
     * @param  JournalBuilder<AgentSession>  $query
     * @param  list<string>  $ids
     * @return list<string>
     */
    private static function readRunningAgentIds(JournalBuilder $query, array $ids): array
    {
        $identities = $query->ofAgents($ids)->running()->oncePerAgent()->limit(count($ids))->get(['agent_id']);

        return array_values($identities->map(fn (AgentSession $session) => $session->agent_id)->all());
    }

    /**
     * The ids of the agent's own sessions, newest first.
     *
     * @return AgentSessionResolver<list<string>>
     */
    protected static function scopeIdsOfAgent(string $agentId, int $limit): self
    {
        return new self(static fn (JournalBuilder $query) => self::readIdsOfAgent($query, $agentId, $limit));
    }

    /**
     * @param  JournalBuilder<AgentSession>  $query
     * @return list<string>
     */
    private static function readIdsOfAgent(JournalBuilder $query, string $agentId, int $limit): array
    {
        $ids = $query
            ->ofAgents([$agentId])
            ->newestFirst()
            ->limit($limit)
            ->pluck('id');

        $sessionIds = array_map(strval(...), $ids->all());

        return array_values($sessionIds);
    }

    /**
     * Locks the session's row, with its start token and agent, so a heartbeat waits for an end or a retirement.
     *
     * @return AgentSessionResolver<AgentSession>
     */
    protected static function scopeLockedForHeartbeat(string $sessionId): self
    {
        return new self(static fn (JournalBuilder $query) => self::readLockedForHeartbeat($query, $sessionId));
    }

    /**
     * @param  JournalBuilder<AgentSession>  $query
     */
    private static function readLockedForHeartbeat(JournalBuilder $query, string $sessionId): AgentSession
    {
        return $query->locked()->whereKey($sessionId)->with(['sessionToken', 'agent'])->firstOrFail();
    }

    /**
     * Holds the session's row shared for this transaction, so it cannot end while a change to its stack goes on.
     *
     * @return AgentSessionResolver<AgentSession>
     */
    protected static function scopeSharedLockFor(string $sessionId): self
    {
        return new self(static fn (JournalBuilder $query) => self::readSharedLockFor($query, $sessionId));
    }

    /**
     * @param  JournalBuilder<AgentSession>  $query
     */
    private static function readSharedLockFor(JournalBuilder $query, string $sessionId): AgentSession
    {
        return $query->locked()->whereKey($sessionId)->firstOrFail();
    }

    /**
     * Whether the target's session still runs, read under a lock.
     *
     * @return AgentSessionResolver<bool>
     */
    protected static function scopeHasLockedRunningTarget(StackTarget $target): self
    {
        return new self(static fn (JournalBuilder $query) => self::readHasLockedRunningTarget($query, $target));
    }

    /**
     * @param  JournalBuilder<AgentSession>  $query
     */
    private static function readHasLockedRunningTarget(JournalBuilder $query, StackTarget $target): bool
    {
        $running = $query->locked()->runningFor($target->agentId)->whereKey($target->sessionId)->first();

        return $running !== null;
    }

    /**
     * The agent's sessions with their session tokens.
     *
     * @return ScopedRecords<AgentSession, AgentSessionResolver<AgentSession> & RecordResolver<AgentSession>, AgentSessionResolver<Option<AgentSession>> & OptionResolver<AgentSession>, AgentSessionResolver<Collection<int, AgentSession>> & CollectionResolver<AgentSession>, AgentSessionResolver<LengthAwarePaginator<int, AgentSession>> & PaginatorResolver<AgentSession>>
     */
    protected static function scopeWithTokensOf(string $agentId): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofAgent($agentId)->withSessionToken());
    }

    /**
     * How many sessions are present at the moment within the window.
     *
     * @return AgentSessionResolver<int>
     */
    protected static function scopePresentCount(CarbonImmutable $observedAt, PresenceWindow $window): self
    {
        return new self(static fn (JournalBuilder $query) => self::readPresentCount($query, $observedAt, $window));
    }

    /**
     * @param  JournalBuilder<AgentSession>  $query
     */
    private static function readPresentCount(
        JournalBuilder $query,
        CarbonImmutable $observedAt,
        PresenceWindow $window,
    ): int {
        return $query->present($observedAt, $window)->count();
    }

    /**
     * The running sessions of these agents.
     *
     * @param  list<string>  $ids
     * @return ScopedRecords<AgentSession, AgentSessionResolver<AgentSession> & RecordResolver<AgentSession>, AgentSessionResolver<Option<AgentSession>> & OptionResolver<AgentSession>, AgentSessionResolver<Collection<int, AgentSession>> & CollectionResolver<AgentSession>, AgentSessionResolver<LengthAwarePaginator<int, AgentSession>> & PaginatorResolver<AgentSession>>
     */
    protected static function scopeRunningOfAgents(array $ids): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofAgents($ids)->running());
    }

    /**
     * Whether any of these agents still has a running session.
     *
     * @param  list<string>  $ids
     * @return AgentSessionResolver<bool>
     */
    protected static function scopeIsAnyRunningOf(array $ids): self
    {
        return new self(static fn (JournalBuilder $query) => self::readIsAnyRunningOf($query, $ids));
    }

    /**
     * @param  JournalBuilder<AgentSession>  $query
     * @param  list<string>  $ids
     */
    private static function readIsAnyRunningOf(JournalBuilder $query, array $ids): bool
    {
        return $query->ofAgents($ids)->running()->exists();
    }

    /**
     * The failed sessions, the most recent first, at most the limit.
     *
     * @return ScopedRecords<AgentSession, AgentSessionResolver<AgentSession> & RecordResolver<AgentSession>, AgentSessionResolver<Option<AgentSession>> & OptionResolver<AgentSession>, AgentSessionResolver<Collection<int, AgentSession>> & CollectionResolver<AgentSession>, AgentSessionResolver<LengthAwarePaginator<int, AgentSession>> & PaginatorResolver<AgentSession>>
     */
    protected static function scopeFailedRecentFirst(int $limit): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->failedRecentFirst()->limit($limit));
    }

    /**
     * The session whose token has this digest, with its token and agent.
     *
     * @return ScopedRecords<AgentSession, AgentSessionResolver<AgentSession> & RecordResolver<AgentSession>, AgentSessionResolver<Option<AgentSession>> & OptionResolver<AgentSession>, AgentSessionResolver<Collection<int, AgentSession>> & CollectionResolver<AgentSession>, AgentSessionResolver<LengthAwarePaginator<int, AgentSession>> & PaginatorResolver<AgentSession>>
     */
    protected static function scopeWithTokenDigest(string $digest): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->withSessionTokenAndAgent()
            ->withSessionTokenDigest($digest));
    }

    /**
     * Whether the agent has a running session.
     *
     * @return AgentSessionResolver<bool>
     */
    protected static function scopeHasRunningOf(string $agentId): self
    {
        return new self(static fn (JournalBuilder $query) => self::readHasRunningOf($query, $agentId));
    }

    /**
     * @param  JournalBuilder<AgentSession>  $query
     */
    private static function readHasRunningOf(JournalBuilder $query, string $agentId): bool
    {
        return $query->runningFor($agentId)->exists();
    }

    /**
     * Whether a session runs on the account.
     *
     * @return AgentSessionResolver<bool>
     */
    protected static function scopeHasRunningOnAccount(string $accountId): self
    {
        return new self(static fn (JournalBuilder $query) => self::readHasRunningOnAccount($query, $accountId));
    }

    /**
     * @param  JournalBuilder<AgentSession>  $query
     */
    private static function readHasRunningOnAccount(JournalBuilder $query, string $accountId): bool
    {
        return $query->ofAccounts([$accountId])->running()->exists();
    }

    /**
     * The agent's newest running session.
     *
     * @return ScopedRecords<AgentSession, AgentSessionResolver<AgentSession> & RecordResolver<AgentSession>, AgentSessionResolver<Option<AgentSession>> & OptionResolver<AgentSession>, AgentSessionResolver<Collection<int, AgentSession>> & CollectionResolver<AgentSession>, AgentSessionResolver<LengthAwarePaginator<int, AgentSession>> & PaginatorResolver<AgentSession>>
     */
    protected static function scopeNewestRunningFor(string $agentId): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->runningFor($agentId)->newestFirst());
    }

    /**
     * The agent's session with this id.
     *
     * @return ScopedRecords<AgentSession, AgentSessionResolver<AgentSession> & RecordResolver<AgentSession>, AgentSessionResolver<Option<AgentSession>> & OptionResolver<AgentSession>, AgentSessionResolver<Collection<int, AgentSession>> & CollectionResolver<AgentSession>, AgentSessionResolver<LengthAwarePaginator<int, AgentSession>> & PaginatorResolver<AgentSession>>
     */
    protected static function scopeOfAgentWithId(string $agentId, string $sessionId): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->whereKey($sessionId)->ofAgent($agentId));
    }

    /**
     * The ids of the agent's running sessions, oldest first, at most this many.
     *
     * @return AgentSessionResolver<list<string>>
     */
    protected static function scopeRunningIdsFor(string $agentId, int $limit): self
    {
        return new self(static fn (JournalBuilder $query) => self::readRunningIdsFor($query, $agentId, $limit));
    }

    /**
     * @param  JournalBuilder<AgentSession>  $query
     * @return list<string>
     */
    private static function readRunningIdsFor(JournalBuilder $query, string $agentId, int $limit): array
    {
        $running = $query->runningFor($agentId)->oldestFirst()->limit($limit);

        return self::idsOf($running->pluck('id')->all());
    }
}
