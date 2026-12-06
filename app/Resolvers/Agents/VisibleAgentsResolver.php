<?php

declare(strict_types=1);

namespace App\Resolvers\Agents;

use App\Actors\Contracts\CurrentActor;
use App\Agents\AgentInspection;
use App\Agents\Models\Agent;
use App\Support\Resolver\CallbackResolver;
use App\Support\Resolver\DelegatingResolver;
use App\Support\Resolver\Resolver;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Collection;

/**
 * The agents of a list that the actor of this request may see, in the list's order: every agent for one who sees
 * every agent, otherwise only the actor itself.
 *
 * @extends DelegatingResolver<Collection<int, Agent>>
 */
#[Scoped]
final class VisibleAgentsResolver extends DelegatingResolver
{
    /**
     * @param  Collection<int, Agent>  $agents
     */
    private function __construct(private readonly Collection $agents) {}

    /**
     * @param  Collection<int, Agent>  $agents
     */
    public static function forAgents(Collection $agents): self
    {
        return new self($agents);
    }

    protected function delegate(): Resolver
    {
        return new CallbackResolver($this->visible(...));
    }

    /**
     * @return Collection<int, Agent>
     */
    private function visible(AgentInspection $inspection, CurrentActor $actors): Collection
    {
        if ($inspection->seesEveryAgent()) {
            return $this->agents->values();
        }

        return $this->agents->where('id', $actors->actor()->id)->values();
    }
}
