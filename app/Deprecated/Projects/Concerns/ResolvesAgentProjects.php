<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Concerns;

use App\Deprecated\Actors\ActorReference;
use App\Agents\Models\Agent;
use App\Deprecated\Resolvers\Agents\AgentResolver;

/**
 * Answers whether an actor is an agent that works in no project, and so runs and classifies in the scratch space.
 *
 * @deprecated
 */
trait ResolvesAgentProjects
{
    private function isAgentWithoutProject(ActorReference $actor): bool
    {
        $agent = AgentResolver::option($actor->id)->resolve();

        return $agent->filter($this->hasNoProject(...))->isDefined();
    }

    private function hasNoProject(Agent $agent): bool
    {
        return $agent->projectOwner()->isGlobal();
    }
}
