<?php

declare(strict_types=1);

namespace App\Deprecated\Resolvers\Agents;

use App\Agents\Models\Agent;
use App\Deprecated\Support\IdListPage;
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
 * The Agent records a caller may read: every method reads within them.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, Agent>
 *
 * Written by php tools/refactor resolver-methods:
 *
 * @method AgentResolver<T> byId(string $id)
 * @method AgentResolver<T> byIds(list<string> $ids)
 * @method AgentResolver<T> locked(ReadLock $mode = ReadLock::Update)
 * @method AgentResolver<T> ignoringMissing()
 * @method AgentResolver<T> unretiredOnIdPage(IdListPage $page)
 * @method AgentResolver<T> byName()
 * @method AgentResolver<T> activeMemberOfInbox(string $inboxId)
 * @method AgentResolver<T> listedChildrenOf(string $agentId)
 * @method AgentResolver<T> subagentListOf(string $agentId)
 * @method AgentResolver<T> projectRemovalBatch(string $projectId)
 * @method AgentResolver<T> assignedListingIn(string $projectId)
 * @method AgentResolver<T> otherListingOutside(string $projectId)
 * @method AgentResolver<T> oldestFirst()
 * @method AgentResolver<T> newestFirst()
 * @method AgentResolver<T> createdBefore(CarbonImmutable $moment)
 * @method AgentResolver<T> createdAfter(CarbonImmutable $moment)
 * @method AgentResolver<T> updatedSince(CarbonImmutable $moment)
 * @method AgentResolver<T> forAgent(string $agentId)
 * @method AgentResolver<T> forAgentSession(string $agentSessionId)
 * @method AgentResolver<T> ofProject(string $projectId)
 * @method AgentResolver<T> ofDefaultInbox(string $defaultInboxId)
 * @method AgentResolver<T> ofParentAgent(string $parentAgentId)
 *
 * @deprecated
 */
class AgentResolver extends ModelResolver
{
    /**
     * @return class-string<Agent>
     */
    public static function modelClass(): string
    {
        return Agent::class;
    }

    /**
     * The record of the id; a missing one is refused by name.
     *
     * @return AgentResolver<Agent>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The record of the id, or none.
     *
     * @return AgentResolver<Option<Agent>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every record of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return AgentResolver<Collection<int, Agent>>
     */
    public static function collection(string|array ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * One page of the records of the ids, the page the request asks for; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return AgentResolver<LengthAwarePaginator<int, Agent>>
     */
    public static function paginator(string|array ...$ids): self
    {
        return self::delegateTo(PaginatorResolver::byId(...$ids));
    }
}
