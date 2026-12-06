<?php

declare(strict_types=1);

namespace App\Resolvers\Agents;

use App\Actors\Contracts\CurrentActor;
use App\Agents\AgentInspection;
use App\Agents\Models\Agent;
use App\Support\Resolver\AbstractResolver;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Collection;

/**
 * The agents of a list that the actor of this request may see, in the list's order: every agent for one who sees
 * every agent, otherwise only the actor itself.
 *
 * @extends AbstractResolver<Collection<int, Agent>>
 */
#[Scoped]
final class VisibleAgentsResolver extends AbstractResolver
{
    /**
     * @param  Collection<int, Agent>  $agents
     */
    private function __construct(
        private readonly Collection $agents,
        private readonly AgentInspection $inspection,
        private readonly CurrentActor $actors,
    ) {}

    /**
     * @param  Collection<int, Agent>  $agents
     */
    public static function forAgents(Collection $agents): self
    {
        return self::construct(agents: $agents);
    }

    /**
     * @return Collection<int, Agent>
     */
    protected function resolveValue(): Collection
    {
        if ($this->inspection->seesEveryAgent()) {
            return $this->agents->values();
        }

        return $this->agents->where('id', $this->actors->actor()->id)->values();
    }
}
