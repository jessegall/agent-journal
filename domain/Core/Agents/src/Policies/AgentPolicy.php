<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Policies;

use App\Engine\Actors\ActorUserReader;
use App\Engine\Actors\Contracts\Actor;
use Domain\Core\Agents\Models\Agent;

/**
 * Who may read and change an agent: its owner, an agent working for that owner, or an owner of the journal. An agent
 * without an owner is for itself and the owners of the journal.
 */
final readonly class AgentPolicy
{
    public function __construct(private ActorUserReader $users) {}

    /**
     * Whether the actor may read what the agent keeps for itself, such as the values of its scripts.
     */
    public function view(Actor $actor, Agent $agent): bool
    {
        return $this->update($actor, $agent);
    }

    /**
     * Whether the actor may change the agent's profile, model and instructions.
     */
    public function update(Actor $actor, Agent $agent): bool
    {
        return $this->users->manages($actor, $agent->owner_actor_id->getOrElse($agent->actor_id));
    }

    /**
     * Whether the actor may delete the agent.
     */
    public function delete(Actor $actor, Agent $agent): bool
    {
        return $this->update($actor, $agent);
    }
}
