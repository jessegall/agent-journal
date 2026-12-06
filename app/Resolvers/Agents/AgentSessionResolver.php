<?php

declare(strict_types=1);

namespace App\Resolvers\Agents;

use App\Agents\Models\AgentSession;
use App\Profiles\ProfileKey;
use App\Resolvers\Agents\Generated\AgentSessionResolverMakers;
use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\CollectionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\OptionResolver;
use App\Support\Resolver\PaginatorResolver;
use App\Support\Resolver\RecordResolver;
use App\Support\Resolver\ScopedRecords;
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
 * @implements ResolvesRecordsContract<AgentSession>
 *
 * @method static ScopedRecords<AgentSession, AgentSessionResolver<AgentSession> & RecordResolver<AgentSession>, AgentSessionResolver<Option<AgentSession>> & OptionResolver<AgentSession>, AgentSessionResolver<Collection<int, AgentSession>> & CollectionResolver<AgentSession>, AgentSessionResolver<LengthAwarePaginator<int, AgentSession>> & PaginatorResolver<AgentSession>> newestSessions(int $limit)
 * @method static ScopedRecords<AgentSession, AgentSessionResolver<AgentSession> & RecordResolver<AgentSession>, AgentSessionResolver<Option<AgentSession>> & OptionResolver<AgentSession>, AgentSessionResolver<Collection<int, AgentSession>> & CollectionResolver<AgentSession>, AgentSessionResolver<LengthAwarePaginator<int, AgentSession>> & PaginatorResolver<AgentSession>> newestSessionsOfAgent(string $agentId, int $limit)
 * @method static ScopedRecords<AgentSession, AgentSessionResolver<AgentSession> & RecordResolver<AgentSession>, AgentSessionResolver<Option<AgentSession>> & OptionResolver<AgentSession>, AgentSessionResolver<Collection<int, AgentSession>> & CollectionResolver<AgentSession>, AgentSessionResolver<LengthAwarePaginator<int, AgentSession>> & PaginatorResolver<AgentSession>> runningFromRevision(ProfileKey $key, int $revision, int $limit)
 * @method static ScopedRecords<AgentSession, AgentSessionResolver<AgentSession> & RecordResolver<AgentSession>, AgentSessionResolver<Option<AgentSession>> & OptionResolver<AgentSession>, AgentSessionResolver<Collection<int, AgentSession>> & CollectionResolver<AgentSession>, AgentSessionResolver<LengthAwarePaginator<int, AgentSession>> & PaginatorResolver<AgentSession>> forUpdate(string $sessionId)
 * @method static ScopedRecords<AgentSession, AgentSessionResolver<AgentSession> & RecordResolver<AgentSession>, AgentSessionResolver<Option<AgentSession>> & OptionResolver<AgentSession>, AgentSessionResolver<Collection<int, AgentSession>> & CollectionResolver<AgentSession>, AgentSessionResolver<LengthAwarePaginator<int, AgentSession>> & PaginatorResolver<AgentSession>> liveOf(string $agentId)
 * @method static ScopedRecords<AgentSession, AgentSessionResolver<AgentSession> & RecordResolver<AgentSession>, AgentSessionResolver<Option<AgentSession>> & OptionResolver<AgentSession>, AgentSessionResolver<Collection<int, AgentSession>> & CollectionResolver<AgentSession>, AgentSessionResolver<LengthAwarePaginator<int, AgentSession>> & PaginatorResolver<AgentSession>> latestOf(string $agentId)
 */
class AgentSessionResolver extends ModelResolver implements ResolvesRecordsContract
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
        return self::withScope(static fn (JournalBuilder $query) => $query->ofAgents([$agentId])->newestFirst()->limit($limit));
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
}
