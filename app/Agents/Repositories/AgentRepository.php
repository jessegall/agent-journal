<?php

declare(strict_types=1);

namespace App\Agents\Repositories;

use App\Actors\Contracts\ActorLabelProvider;
use App\Agents\AgentLabel;
use App\Agents\Models\Agent;
use App\Resolvers\Agents\AgentResolver;
use App\Resolvers\Agents\VisibleAgentsResolver;
use App\Sessions\Contracts\AgentRepository as AgentRepositoryContract;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Attributes\Resolver;

/**
 * Reads agent labels for the actor of this request: the user sees every agent, an agent only itself. Without an actor
 * it refuses before reading anything.
 */
final readonly class AgentRepository implements ActorLabelProvider, AgentRepositoryContract
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private AgentResolver $agent,

    ) {}

    /**
     * @param  array<int, string>  $ids
     * @return array<string, AgentLabel>
     */
    public function labelsFor(array $ids): array
    {
        $distinct = array_unique($ids);

        $named = $this->agent->withScope(fn (JournalBuilder $query) => $query->whereKey($distinct))
            ->many()
            ->resolve();

        $visible = VisibleAgentsResolver::forAgents($named)->resolve();

        return $visible->mapWithKeys(fn (Agent $agent) => [$agent->id => new AgentLabel($agent->id, $agent->name)])
            ->all();
    }

    /**
     * @param  list<string>  $actorIds
     * @return array<string, string>
     */
    public function namesOf(array $actorIds): array
    {
        return array_map(fn (AgentLabel $label) => $label->name, $this->labelsFor($actorIds));
    }
}
