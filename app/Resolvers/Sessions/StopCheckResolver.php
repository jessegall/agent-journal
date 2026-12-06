<?php

declare(strict_types=1);

namespace App\Resolvers\Sessions;

use App\Actors\ActorReference;
use App\Agents\Models\Agent;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Scripts\Dtos\StopCheckReference;
use App\Sessions\Dtos\StopIdentity;
use App\Sessions\Enums\StopCheckStatus;
use App\Sessions\Models\StopCheck;
use App\Support\Eloquent\AgentSessionScope;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The StopCheck records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, StopCheck>
 *
 * @method StopCheckResolver one(string $id)
 * @method StopCheckResolver option(string $id)
 * @method StopCheckResolver collection(string ...$ids)
 * @method StopCheckResolver paginator(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection passedUncertified(int $limit)
 * @method ScopedRecordSelection forStop(StopIdentity $stop)
 * @method StopCheckResolver agentFor(StopCheckReference $attempt)
 * @method ScopedRecordSelection withIdAndResults(string $attemptId)
 */
class StopCheckResolver extends ModelResolver
{
    /**
     * @return class-string<StopCheck>
     */
    public static function modelClass(): string
    {
        return StopCheck::class;
    }

    /**
     * Attempts whose final checks passed and whose work is not yet certified, oldest first: their stop was answered before the host reported, or never came back.
     *
     * @return ScopedRecordSelection<StopCheck>
     */
    protected static function scopePassedUncertified(int $limit): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->withoutGlobalScope(AgentSessionScope::class)
            ->inState(StopCheckStatus::Passed)
            ->uncertified()
            ->oldestFirst()
            ->limit($limit));
    }

    /**
     * The check of this stop, whichever session's.
     *
     * @return ScopedRecordSelection<StopCheck>
     */
    protected static function scopeForStop(StopIdentity $stop): ScopedRecordSelection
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
    protected static function scopeAgentFor(StopCheckReference $attempt): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readAgentFor($query, $attempt));
    }

    /**
     * @param  JournalBuilder<StopCheck>  $query
     */
    private static function readAgentFor(JournalBuilder $query, StopCheckReference $attempt): ActorReference
    {
        $sessionId = $query->withoutGlobalScope(AgentSessionScope::class)->findOrFail($attempt->attemptId)
            ->session_id;

        return ActorReference::ofClass(Agent::class, AgentSessionResolver::one($sessionId)->resolve()->agent_id);
    }

    /**
     * The stop check with this id and its results.
     *
     * @return ScopedRecordSelection<StopCheck>
     */
    protected static function scopeWithIdAndResults(string $attemptId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->withResults()->whereKey($attemptId));
    }
}
