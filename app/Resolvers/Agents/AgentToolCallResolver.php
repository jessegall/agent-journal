<?php

declare(strict_types=1);

namespace App\Resolvers\Agents;

use App\Actors\ActorReference;
use App\Agents\Models\Agent;
use App\Agents\Models\AgentToolCall;
use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Agents\Generated\AgentToolCallResolverMakers;
use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;

/**
 * The AgentToolCall records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in AgentToolCallResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<AgentToolCall>
 */
class AgentToolCallResolver extends ModelResolver implements ResolvesRecordsContract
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
    public static function newestOf(ActorReference $agent): self
    {
        return new self(static fn (JournalBuilder $query) => self::readNewestOf($query, $agent));
    }

    /**
     * @param  JournalBuilder<AgentToolCall>  $query
     * @return Collection<int, AgentToolCall>
     */
    private static function readNewestOf(JournalBuilder $query, ActorReference $agent): Collection
    {
        return $query->ownedBy($agent)->newestFirst()->limit(AgentToolCall::LOG_LIMIT)->get();
    }

    /**
     * The agent's calls made between the two moments, newest first, at most a log's worth.
     *
     * @return AgentToolCallResolver<list<AgentToolCall>>
     */
    public static function newestOfDuring(ActorReference $agent, CarbonImmutable $from, CarbonImmutable $until): self
    {
        return new self(static fn (JournalBuilder $query) => self::readNewestOfDuring($query, $agent, $from, $until));
    }

    /**
     * @param  JournalBuilder<AgentToolCall>  $query
     * @return list<AgentToolCall>
     */
    private static function readNewestOfDuring(
        JournalBuilder $query,
        ActorReference $agent,
        CarbonImmutable $from,
        CarbonImmutable $until,
    ): array {
        $calls = $query->ownedBy($agent)->madeBetween($from, $until)->newestFirst()->limit(AgentToolCall::LOG_LIMIT)
            ->get();

        return array_values($calls->all());
    }

    /**
     * The agent's calls past the newest the log keeps, at most a log's worth at a time.
     *
     * @return AgentToolCallResolver<Collection<int, AgentToolCall>>
     */
    public static function pastLimitOf(ActorReference $agent): self
    {
        return new self(static fn (JournalBuilder $query) => self::readPastLimitOf($query, $agent));
    }

    /**
     * @param  JournalBuilder<AgentToolCall>  $query
     * @return Collection<int, AgentToolCall>
     */
    private static function readPastLimitOf(JournalBuilder $query, ActorReference $agent): Collection
    {
        return $query->ownedBy($agent)->newestFirst()->offset(AgentToolCall::LOG_LIMIT)->limit(AgentToolCall::LOG_LIMIT)->get();
    }

    /**
     * One call of an agent's log, by its id; a call of another agent is missing.
     *
     * @return AgentToolCallResolver<AgentToolCall>
     */
    public static function requiredOf(string $agentId, string $id): self
    {
        return new self(static fn (JournalBuilder $query) => self::readRequiredOf($query, $agentId, $id));
    }

    /**
     * @param  JournalBuilder<AgentToolCall>  $query
     */
    private static function readRequiredOf(JournalBuilder $query, string $agentId, string $id): AgentToolCall
    {
        $agent = ActorReference::of(AgentResolver::oneById($agentId)->resolve());

        return $query->ownedBy($agent)->whereKey($id)->option()
            ->getOrThrow(ModelMissing::for(AgentToolCall::class, $id));
    }
}
