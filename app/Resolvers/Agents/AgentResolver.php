<?php

declare(strict_types=1);

namespace App\Resolvers\Agents;

use App\Agents\Models\Agent;
use App\Resolvers\Agents\Concerns\AgentResolverIdeSupport;
use App\Resolvers\Agents\Scopes\AgentResolverScopes;
use App\Support\Resolver\ModelResolver;
use PhpOption\Option;
use Illuminate\Support\Collection;
use App\Support\Resolver\Enums\ReadLock;
use App\Support\IdListPage;
use Carbon\CarbonImmutable;

/**
 * The Agent records a caller may read: every method reads within them.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, Agent>
 *
 * Written by php tools/refactor resolver-methods:
 * @method static AgentResolver<Agent> one(string $id)
 * @method static AgentResolver<Option<Agent>> option(string $id)
 * @method static AgentResolver<Collection<int, Agent>> collection(string|iterable ...$ids)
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
}
