<?php

declare(strict_types=1);

namespace App\Resolvers\Agents;

use App\Actors\PresenceWindow;
use App\Agents\Models\AgentSession;
use App\Agents\Resources\AgentSessionResource;
use App\Models\Support\JournalBuilder;
use App\Resolvers\Agents\Scopes\AgentSessionResolverScopes;
use App\Sessions\Models\SessionTurn;
use App\States\Data\StackTarget;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecordSelection;
use App\Support\Resolver\Scopes\PredicateScope;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The AgentSession records a caller may read: every method reads within them.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, AgentSession>
 */
class AgentSessionResolver extends ModelResolver
{
    use AgentSessionResolverScopes;

    /**
     * @return class-string<AgentSession>
     */
    public static function modelClass(): string
    {
        return AgentSession::class;
    }

    /**
     * The AgentSession of the id; a missing one is refused by name.
     *
     * @return AgentSessionResolver<AgentSession>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The AgentSession of the id, or none.
     *
     * @return AgentSessionResolver<Option<AgentSession>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every AgentSession of the ids, in key order; a missing one is refused by name.
     *
     * @return AgentSessionResolver<Collection<int, AgentSession>>
     */
    public static function collection(string ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * The sessions that may still act.
     */
    public function running(): static
    {
        return $this->within(new PredicateScope('running'));
    }

    /**
     * Each account's newest sessions, newest first, by account id; at most the limit per account.
     *
     * @param  list<string>  $ids
     * @return AgentSessionResolver<array<string, list<AgentSession>>>
     */
    public static function recentForAccounts(array $ids, int $limit): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readRecentForAccounts($query, $ids, $limit));
    }

    /**
     * @param  JournalBuilder<AgentSession>  $query
     * @param  list<string>  $ids
     * @return array<string, list<AgentSession>>
     */
    private static function readRecentForAccounts(JournalBuilder $query, array $ids, int $limit): array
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
    public static function runningCountsFor(array $accountIds): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readRunningCountsFor($query, $accountIds));
    }

    /**
     * @param  JournalBuilder<AgentSession>  $query
     * @param  list<string>  $accountIds
     * @return array<string, int>
     */
    private static function readRunningCountsFor(JournalBuilder $query, array $accountIds): array
    {
        return $query->running()->ofAccounts($accountIds)->countedByAccount()
            ->pluck('running_count', 'account_id')->map(fn (mixed $count) => (int) $count)->all();
    }

    /**
     * The running sessions asked to depart, at most a hundred.
     *
     * @return AgentSessionResolver<list<string>>
     */
    public static function departingIds(): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readDepartingIds($query));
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
    public static function historyFor(string $agentId): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readHistoryFor($query, $agentId));
    }

    /**
     * @param  JournalBuilder<AgentSession>  $query
     * @return list<AgentSession>
     */
    private static function readHistoryFor(JournalBuilder $query, string $agentId): array
    {
        $sessions = $query->ofAgent($agentId)->newestFirst()->limit(AgentSession::HISTORY_MAXIMUM)->get()->all();

        return array_values($sessions);
    }

    /**
     * The resource of the agent's newest running session; none when it runs none.
     *
     * @return AgentSessionResolver<AgentSessionResource|null>
     */
    public static function liveResourceFor(string $agentId): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readLiveResourceFor($query, $agentId));
    }

    /**
     * @param  JournalBuilder<AgentSession>  $query
     */
    private static function readLiveResourceFor(JournalBuilder $query, string $agentId): AgentSessionResource|null
    {
        $session = $query->runningFor($agentId)->newestFirst()->first();

        if ($session === null) {
            return null;
        }

        return $session->asResource();
    }

    /**
     * Each agent's newest session, running or ended, by agent id; an agent that never ran has none.
     *
     * @param  array<int, int|string>  $ids
     * @return AgentSessionResolver<array<string, AgentSession>>
     */
    public static function latestForAgents(array $ids): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readLatestForAgents($query, $ids));
    }

    /**
     * @param  JournalBuilder<AgentSession>  $query
     * @param  array<int, int|string>  $ids
     * @return array<string, AgentSession>
     */
    private static function readLatestForAgents(JournalBuilder $query, array $ids): array
    {
        return $query->newestOfEach($ids)->limit(count($ids))->get()->keyBy('agent_id')->all();
    }

    /**
     * Which of the agents run a session.
     *
     * @param  list<string>  $ids
     * @return AgentSessionResolver<list<string>>
     */
    public static function runningAgentIds(array $ids): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readRunningAgentIds($query, $ids));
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
     * Whether the target's session still runs, read under a lock.
     *
     * @return AgentSessionResolver<bool>
     */
    public static function isTargetRunning(StackTarget $target): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readIsTargetRunning($query, $target));
    }

    /**
     * @param  JournalBuilder<AgentSession>  $query
     */
    private static function readIsTargetRunning(JournalBuilder $query, StackTarget $target): bool
    {
        $running = $query->runningFor($target->agentId)->whereKey($target->sessionId)->first();

        return $running !== null;
    }

    /**
     * How many sessions are present at the moment within the window.
     *
     * @return AgentSessionResolver<int>
     */
    public static function presentCount(CarbonImmutable $observedAt, PresenceWindow $window): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readPresentCount($query, $observedAt, $window));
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
     * @return ScopedRecordSelection<AgentSession>
     */
    public static function runningForAgents(array $ids): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofAgents($ids)->running());
    }

    /**
     * Whether any of these agents still has a running session.
     *
     * @param  list<string>  $ids
     * @return AgentSessionResolver<bool>
     */
    public static function isAnyRunningFor(array $ids): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readIsAnyRunningFor($query, $ids));
    }

    /**
     * @param  JournalBuilder<AgentSession>  $query
     * @param  list<string>  $ids
     */
    private static function readIsAnyRunningFor(JournalBuilder $query, array $ids): bool
    {
        return $query->ofAgents($ids)->running()->exists();
    }

    /**
     * The failed sessions, the most recent first, at most the limit.
     *
     * @return ScopedRecordSelection<AgentSession>
     */
    public static function failedRecentFirst(int $limit): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->failedRecentFirst()->limit($limit));
    }

    /**
     * The session whose token has this digest, with its token and agent.
     *
     * @return ScopedRecordSelection<AgentSession>
     */
    public static function withTokenDigest(string $digest): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->withSessionTokenAndAgent()
            ->withSessionTokenDigest($digest));
    }

    /**
     * Whether a session runs on the account.
     *
     * @return AgentSessionResolver<bool>
     */
    public static function hasRunningOnAccount(string $accountId): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readHasRunningOnAccount($query, $accountId));
    }

    /**
     * @param  JournalBuilder<AgentSession>  $query
     */
    private static function readHasRunningOnAccount(JournalBuilder $query, string $accountId): bool
    {
        return $query->ofAccounts([$accountId])->running()->exists();
    }

    /**
     * The agent's session with this id.
     *
     * @return ScopedRecordSelection<AgentSession>
     */
    public static function forAgentWithId(string $agentId, string $sessionId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->whereKey($sessionId)->ofAgent($agentId));
    }

    /**
     * The ids of the agent's running sessions, oldest first, at most this many.
     *
     * @return AgentSessionResolver<list<string>>
     */
    public static function runningIdsFor(string $agentId, int $limit): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readRunningIdsFor($query, $agentId, $limit));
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

    /**
     * How many turns the sessions took since the moment.
     *
     * @return AgentSessionResolver<int>
     */
    public static function turnCountSince(CarbonImmutable $since): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readTurnCountSince($since));
    }

    private static function readTurnCountSince(CarbonImmutable $since): int
    {
        return SessionTurn::query()->createdSince($since)->count();
    }
}
