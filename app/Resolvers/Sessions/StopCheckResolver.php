<?php

declare(strict_types=1);

namespace App\Resolvers\Sessions;

use App\Actors\ActorReference;
use App\Agents\Models\Agent;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Resolvers\Sessions\Generated\StopCheckResolverMakers;
use App\Scripts\Dtos\StopCheckReference;
use App\Sessions\Dtos\StopIdentity;
use App\Sessions\Enums\StopCheckStatus;
use App\Sessions\Models\StopCheck;
use App\Support\Eloquent\AgentSessionScope;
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
 * The StopCheck records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in StopCheckResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<StopCheck>
 *
 * @method static ScopedRecords<StopCheck, StopCheckResolver<StopCheck> & RecordResolver<StopCheck>, StopCheckResolver<Option<StopCheck>> & OptionResolver<StopCheck>, StopCheckResolver<Collection<int, StopCheck>> & CollectionResolver<StopCheck>, StopCheckResolver<LengthAwarePaginator<int, StopCheck>> & PaginatorResolver<StopCheck>> passedUncertified(int $limit)
 * @method static ScopedRecords<StopCheck, StopCheckResolver<StopCheck> & RecordResolver<StopCheck>, StopCheckResolver<Option<StopCheck>> & OptionResolver<StopCheck>, StopCheckResolver<Collection<int, StopCheck>> & CollectionResolver<StopCheck>, StopCheckResolver<LengthAwarePaginator<int, StopCheck>> & PaginatorResolver<StopCheck>> openedFor(StopIdentity $stop)
 * @method static ScopedRecords<StopCheck, StopCheckResolver<StopCheck> & RecordResolver<StopCheck>, StopCheckResolver<Option<StopCheck>> & OptionResolver<StopCheck>, StopCheckResolver<Collection<int, StopCheck>> & CollectionResolver<StopCheck>, StopCheckResolver<LengthAwarePaginator<int, StopCheck>> & PaginatorResolver<StopCheck>> ofStop(StopIdentity $stop)
 * @method static ScopedRecords<StopCheck, StopCheckResolver<StopCheck> & RecordResolver<StopCheck>, StopCheckResolver<Option<StopCheck>> & OptionResolver<StopCheck>, StopCheckResolver<Collection<int, StopCheck>> & CollectionResolver<StopCheck>, StopCheckResolver<LengthAwarePaginator<int, StopCheck>> & PaginatorResolver<StopCheck>> withResults(string $attemptId)
 */
class StopCheckResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use StopCheckResolverMakers<T>
     */
    use StopCheckResolverMakers;

    /**
     * Attempts whose final checks passed and whose work is not yet certified, oldest first: their stop was answered before the host reported, or never came back.
     *
     * @return ScopedRecords<StopCheck, StopCheckResolver<StopCheck> & RecordResolver<StopCheck>, StopCheckResolver<Option<StopCheck>> & OptionResolver<StopCheck>, StopCheckResolver<Collection<int, StopCheck>> & CollectionResolver<StopCheck>, StopCheckResolver<LengthAwarePaginator<int, StopCheck>> & PaginatorResolver<StopCheck>>
     */
    protected static function scopePassedUncertified(int $limit): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->withoutGlobalScope(AgentSessionScope::class)
            ->inState(StopCheckStatus::Passed)
            ->uncertified()
            ->oldestFirst()
            ->limit($limit));
    }

    /**
     * The check of this stop once it was opened, whichever session's.
     *
     * @return ScopedRecords<StopCheck, StopCheckResolver<StopCheck> & RecordResolver<StopCheck>, StopCheckResolver<Option<StopCheck>> & OptionResolver<StopCheck>, StopCheckResolver<Collection<int, StopCheck>> & CollectionResolver<StopCheck>, StopCheckResolver<LengthAwarePaginator<int, StopCheck>> & PaginatorResolver<StopCheck>>
     */
    protected static function scopeOpenedFor(StopIdentity $stop): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->withoutGlobalScope(AgentSessionScope::class)
            ->ofStop($stop));
    }

    /**
     * The check of this stop, whichever session's.
     *
     * @return ScopedRecords<StopCheck, StopCheckResolver<StopCheck> & RecordResolver<StopCheck>, StopCheckResolver<Option<StopCheck>> & OptionResolver<StopCheck>, StopCheckResolver<Collection<int, StopCheck>> & CollectionResolver<StopCheck>, StopCheckResolver<LengthAwarePaginator<int, StopCheck>> & PaginatorResolver<StopCheck>>
     */
    protected static function scopeOfStop(StopIdentity $stop): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->withoutGlobalScope(AgentSessionScope::class)
            ->ofStop($stop));
    }

    /**
     * The agent whose session made the attempt, as the actor that asks for help when its stop is held.
     *
     * @return StopCheckResolver<ActorReference>
     */
    public static function agentOf(StopCheckReference $attempt): self
    {
        return new self(static fn (JournalBuilder $query) => self::readAgentOf($query, $attempt));
    }

    /**
     * @param  JournalBuilder<StopCheck>  $query
     */
    private static function readAgentOf(JournalBuilder $query, StopCheckReference $attempt): ActorReference
    {
        $sessionId = $query->withoutGlobalScope(AgentSessionScope::class)->findOrFail($attempt->attemptId)
            ->session_id;

        return ActorReference::ofClass(Agent::class, AgentSessionResolver::oneById($sessionId)->resolve()->agent_id);
    }

    /**
     * The stop check with this id and its results.
     *
     * @return ScopedRecords<StopCheck, StopCheckResolver<StopCheck> & RecordResolver<StopCheck>, StopCheckResolver<Option<StopCheck>> & OptionResolver<StopCheck>, StopCheckResolver<Collection<int, StopCheck>> & CollectionResolver<StopCheck>, StopCheckResolver<LengthAwarePaginator<int, StopCheck>> & PaginatorResolver<StopCheck>>
     */
    protected static function scopeWithResults(string $attemptId): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->withResults()->whereKey($attemptId));
    }
}
