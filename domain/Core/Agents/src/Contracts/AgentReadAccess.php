<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Contracts;

use App\Engine\Actors\Contracts\Actor;
use Domain\Core\Agents\Policies\AgentPolicy;
use Illuminate\Container\Attributes\Bind;

/**
 * Whether someone may read an agent, decided by the policy of agents.
 */
#[Bind(AgentPolicy::class)]
interface AgentReadAccess
{
    /**
     * Whether the viewer may read what the agent did; false for an agent that does not exist.
     */
    public function mayRead(Actor $viewer, string $agentId): bool;

    /**
     * The ids among those given of the agents whose work the viewer may read.
     *
     * @param  Actor  $viewer
     * @param  list<string>  $agentIds
     * @return list<string>
     */
    public function readableIds(Actor $viewer, array $agentIds): array;
}
