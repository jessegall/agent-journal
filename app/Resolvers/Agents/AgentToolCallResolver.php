<?php

declare(strict_types=1);

namespace App\Resolvers\Agents;

use App\Actors\ActorReference;
use App\Agents\Models\Agent;
use App\Agents\Models\AgentToolCall;
use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Agents\Generated\AgentToolCallResolverMakers;
use App\Resolvers\Contracts\SubjectResolver;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use Carbon\CarbonImmutable;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The AgentToolCall records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in AgentToolCallResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements SubjectResolver<AgentToolCall>
 *
 * @method static AgentToolCallResolver<AgentToolCall> & RecordResolver<AgentToolCall> oneById(string $id)
 * @method static AgentToolCallResolver<Option<AgentToolCall>> & OptionResolver<AgentToolCall> optionalById(string $id)
 * @method static AgentToolCallResolver<Collection<int, AgentToolCall>> & CollectionResolver<AgentToolCall> manyById(string ...$ids)
 * @method static AgentToolCallResolver<LengthAwarePaginator<int, AgentToolCall>> & PaginatorResolver<AgentToolCall> pageById(RecordPage $page, string ...$ids)
 * @method static AgentToolCallResolver<Collection<int, AgentToolCall>> newestOf(ActorReference $agent)
 * @method static AgentToolCallResolver<list<AgentToolCall>> newestOfDuring(ActorReference $agent, CarbonImmutable $from, CarbonImmutable $until)
 * @method static AgentToolCallResolver<Collection<int, AgentToolCall>> pastLimitOf(ActorReference $agent)
 * @method static AgentToolCallResolver<AgentToolCall> requiredOf(string $agentId, string $id)
 */
class AgentToolCallResolver extends ModelResolver implements SubjectResolver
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
    protected static function scopeNewestOf(ActorReference $agent): self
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
    protected static function scopeNewestOfDuring(ActorReference $agent, CarbonImmutable $from, CarbonImmutable $until): self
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
    protected static function scopePastLimitOf(ActorReference $agent): self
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
    protected static function scopeRequiredOf(string $agentId, string $id): self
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
