<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Contracts;

use App\Engine\Actors\Contracts\Actor;
use Domain\Core\Agents\Policies\AgentPolicy;
use Illuminate\Container\Attributes\Bind;

/**
 * Whether someone may change an agent, decided by the policy of agents.
 */
#[Bind(AgentPolicy::class)]
interface AgentChangeAccess
{
    /**
     * Whether the actor may change the agent; false for an agent that is not there.
     */
    public function mayChange(Actor $actor, string $agentId): bool;
}
