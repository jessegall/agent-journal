<?php

declare(strict_types=1);

namespace App\Resolvers\Agents;

use App\Actors\ActorReference;
use App\Agents\Models\Agent;
use App\Agents\Models\AgentToolCall;
use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Agents\Generated\AgentToolCallResolverMakers;
use App\Resolvers\Contracts\TargetResolver;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use Illuminate\Support\Collection;

/**
 * The AgentToolCall records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in AgentToolCallResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements TargetResolver<AgentToolCall>
 *
 * @method AgentToolCallResolver oneById(string $id)
 * @method AgentToolCallResolver optionalById(string $id)
 * @method AgentToolCallResolver manyById(string ...$ids)
 * @method AgentToolCallResolver pageById(RecordPage $page, string ...$ids)
 * @method AgentToolCallResolver newestFor(ActorReference $agent)
 * @method AgentToolCallResolver pastLimitFor(ActorReference $agent)
 * @method AgentToolCallResolver requiredFor(string $agentId, string $id)
 */
class AgentToolCallResolver extends ModelResolver implements TargetResolver
{
    /**
     * @use AgentToolCallResolverMakers<T>
     */
    use AgentToolCallResolverMakers;

    /**
     * The agent's logged calls, newest first.
     *
     * @return AgentToolCallResolver<Collection<int, AgentToolCall>>
     */
    protected static function scopeNewestFor(ActorReference $agent): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readNewestFor($query, $agent));
    }

    /**
     * @param  JournalBuilder<AgentToolCall>  $query
     * @return Collection<int, AgentToolCall>
     */
    private static function readNewestFor(JournalBuilder $query, ActorReference $agent): Collection
    {
        return $query->ownedBy($agent)->newestFirst()->limit(AgentToolCall::LOG_LIMIT)->get();
    }

    /**
     * The agent's calls past the newest the log keeps, at most a log's worth at a time.
     *
     * @return AgentToolCallResolver<Collection<int, AgentToolCall>>
     */
    protected static function scopePastLimitFor(ActorReference $agent): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readPastLimitFor($query, $agent));
    }

    /**
     * @param  JournalBuilder<AgentToolCall>  $query
     * @return Collection<int, AgentToolCall>
     */
    private static function readPastLimitFor(JournalBuilder $query, ActorReference $agent): Collection
    {
        return $query->ownedBy($agent)->newestFirst()->offset(AgentToolCall::LOG_LIMIT)->limit(AgentToolCall::LOG_LIMIT)->get();
    }

    /**
     * One call of an agent's log, by its id; a call of another agent is missing.
     *
     * @return AgentToolCallResolver<AgentToolCall>
     */
    protected static function scopeRequiredFor(string $agentId, string $id): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readRequiredFor($query, $agentId, $id));
    }

    /**
     * @param  JournalBuilder<AgentToolCall>  $query
     */
    private static function readRequiredFor(JournalBuilder $query, string $agentId, string $id): AgentToolCall
    {
        $agent = ActorReference::of(AgentResolver::oneById($agentId)->resolve());

        return $query->ownedBy($agent)->whereKey($id)->option()
            ->getOrThrow(ModelMissing::for(AgentToolCall::class, $id));
    }
}
