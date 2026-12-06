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
 * @method static AgentToolCallResolver<Collection<int, AgentToolCall>> newestFor(ActorReference $agent)
 * @method static AgentToolCallResolver<Collection<int, AgentToolCall>> pastLimitFor(ActorReference $agent)
 * @method static AgentToolCallResolver<AgentToolCall> requiredFor(string $agentId, string $id)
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
