<?php

declare(strict_types=1);

namespace App\Resolvers\Agents;

use App\Agents\Models\AgentSession;
use App\Models\Support\JournalBuilder;
use App\Resolvers\Agents\Concerns\AgentSessionResolverIdeSupport;
use App\Resolvers\Agents\Scopes\AgentSessionResolverScopes;
use App\Sessions\Models\SessionTurn;
use App\Support\IdList;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecordSelection;
use Carbon\CarbonImmutable;

/**
 * The AgentSession records a caller may read: every method reads within them.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, AgentSession>
 */
class AgentSessionResolver extends ModelResolver
{
    use AgentSessionResolverIdeSupport;
    use AgentSessionResolverScopes;

    /**
     * The sessions that may still act.
     */
    public function running(): static
    {
        return $this->within(self::scopeRunning());
    }

    /**
     * Each account's newest sessions, newest first, by account id; at most the limit per account.
     *
     * @param  string|list<string>  ...$ids
     * @return AgentSessionResolver<array<string, list<AgentSession>>>
     */
    public static function recentForAccounts(int $limit, array|string ...$ids): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readRecentForAccounts($query, $limit, ...$ids));
    }

    /**
     * @param  JournalBuilder<AgentSession>  $query
     * @param  string|list<string>  ...$ids
     * @return array<string, list<AgentSession>>
     */
    private static function readRecentForAccounts(JournalBuilder $query, int $limit, array|string ...$ids): array
    {
        $recent = [];

        foreach ($query->recentOfEachAccount($limit, ...$ids)->get() as $session) {
            $recent[$session->account_id][] = $session;
        }

        return $recent;
    }

    /**
     * How many running sessions each account has, by account id; an account with none is left out.
     *
     * @param  string|list<string>  ...$accountIds
     * @return AgentSessionResolver<array<string, int>>
     */
    public static function runningCountsFor(array|string ...$accountIds): self
    {
        $flatAccountIds = IdList::flatten($accountIds);

        return self::reading(static fn (JournalBuilder $query) => self::readRunningCountsFor($query, $flatAccountIds));
    }

    /**
     * @param  JournalBuilder<AgentSession>  $query
     * @param  string|list<string>  ...$accountIds
     * @return array<string, int>
     */
    private static function readRunningCountsFor(JournalBuilder $query, array|string ...$accountIds): array
    {
        $flatAccountIds = IdList::flatten($accountIds);

        return $query->running()->ofAccounts($flatAccountIds)->countedByAccount()
            ->pluck('running_count', 'account_id')->map(fn (mixed $count) => (int) $count)->all();
    }

    /**
     * Each agent's newest session, running or ended, by agent id; an agent that never ran has none.
     *
     * @param  array<int, int|string>  $ids
     * @return AgentSessionResolver<array<string, AgentSession>>
     */
    public static function latestForAgents(array|string ...$ids): self
    {
        $flatIds = IdList::flatten($ids);

        return self::reading(static fn (JournalBuilder $query) => self::readLatestForAgents($query, $flatIds));
    }

    /**
     * @param  JournalBuilder<AgentSession>  $query
     * @param  array<int, int|string>  $ids
     * @return array<string, AgentSession>
     */
    private static function readLatestForAgents(JournalBuilder $query, array|string ...$ids): array
    {
        $flatIds = IdList::flatten($ids);

        return $query->newestOfEach($flatIds)->limit(count($flatIds))->get()->keyBy('agent_id')->all();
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
        return $query->ofAccounts($accountId)->running()->exists();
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
     * The running sessions of these agents.
     *
     * @param  string|list<string>  ...$ids
     * @return ScopedRecordSelection<AgentSession>
     */
    public static function runningForAgents(array|string ...$ids): ScopedRecordSelection
    {
        $flatIds = IdList::flatten($ids);

        return self::withScope(static fn (JournalBuilder $query) => $query->ofAgents($flatIds)->running());
    }
}
