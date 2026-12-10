<?php

declare(strict_types=1);

namespace App\Deprecated\Resolvers\Agents;

use App\Agents\Models\AgentSession;
use App\Deprecated\Models\Support\JournalBuilder;
use App\Deprecated\Sessions\Support\StartProfileKey;
use App\Deprecated\Support\IdList;
use App\Deprecated\Support\Resolver\Delegates\CollectionResolver;
use App\Deprecated\Support\Resolver\Delegates\OneResolver;
use App\Deprecated\Support\Resolver\Delegates\OptionResolver;
use App\Deprecated\Support\Resolver\Delegates\PaginatorResolver;
use App\Deprecated\Support\Resolver\Enums\ReadLock;
use App\Deprecated\Support\Resolver\ModelResolver;
use Carbon\CarbonImmutable;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The AgentSession records a caller may read: every method reads within them.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, AgentSession>
 *
 * Written by php tools/refactor resolver-methods:
 *
 * @method AgentSessionResolver<T> byId(string $id)
 * @method AgentSessionResolver<T> byIds(list<string> $ids)
 * @method AgentSessionResolver<T> locked(ReadLock $mode = ReadLock::Update)
 * @method AgentSessionResolver<T> ignoringMissing()
 * @method AgentSessionResolver<T> withRunningDriver()
 * @method AgentSessionResolver<T> havingUnwatchedTurns()
 * @method AgentSessionResolver<T> departingBatch()
 * @method AgentSessionResolver<T> idleDriverBatch()
 * @method AgentSessionResolver<T> stoppingDriverBatch()
 * @method AgentSessionResolver<T> ofAccounts(string|list<string> ...$ids)
 * @method AgentSessionResolver<T> recentOfEachAccount(int $limit, string|list<string> ...$ids)
 * @method AgentSessionResolver<T> holdingProject(string $projectId)
 * @method AgentSessionResolver<T> withTakenTurns()
 * @method AgentSessionResolver<T> staying()
 * @method AgentSessionResolver<T> oldestFirst()
 * @method AgentSessionResolver<T> holdingPassedUncertifiedStops()
 * @method AgentSessionResolver<T> liveForAgent(string $agentId)
 * @method AgentSessionResolver<T> runningFor(string $agentId)
 * @method AgentSessionResolver<T> runningInInbox(string $inboxId)
 * @method AgentSessionResolver<T> countingTurnsSince(CarbonImmutable $moment)
 * @method AgentSessionResolver<T> failedRecentFirst()
 * @method AgentSessionResolver<T> running()
 * @method AgentSessionResolver<T> ofInboxMembers(string|list<string> ...$ids)
 * @method AgentSessionResolver<T> revocationBatch(StartProfileKey $key, int $revision)
 * @method AgentSessionResolver<T> ofAgent(string $agentId)
 * @method AgentSessionResolver<T> historyOf(string $agentId)
 * @method AgentSessionResolver<T> withSessionTokenDigest(string $digest)
 * @method AgentSessionResolver<T> newestFirst()
 * @method AgentSessionResolver<T> createdBefore(CarbonImmutable $moment)
 * @method AgentSessionResolver<T> createdAfter(CarbonImmutable $moment)
 * @method AgentSessionResolver<T> updatedSince(CarbonImmutable $moment)
 * @method AgentSessionResolver<T> ofSkillGeneration(string $skillGenerationId)
 * @method AgentSessionResolver<T> forAgentStackRecord(string $agentStackRecordId)
 *
 * @deprecated
 */
class AgentSessionResolver extends ModelResolver
{
    /**
     * @return class-string<AgentSession>
     */
    public static function modelClass(): string
    {
        return AgentSession::class;
    }

    /**
     * The record of the id; a missing one is refused by name.
     *
     * @return AgentSessionResolver<AgentSession>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The record of the id, or none.
     *
     * @return AgentSessionResolver<Option<AgentSession>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every record of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return AgentSessionResolver<Collection<int, AgentSession>>
     */
    public static function collection(string|array ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * One page of the records of the ids, the page the request asks for; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return AgentSessionResolver<LengthAwarePaginator<int, AgentSession>>
     */
    public static function paginator(string|array ...$ids): self
    {
        return self::delegateTo(PaginatorResolver::byId(...$ids));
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
}
