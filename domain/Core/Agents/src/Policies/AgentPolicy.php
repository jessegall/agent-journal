<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Policies;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Support\AgentOwners;

/**
 * Who may change an agent: its owner, or an agent working for that owner. An agent without an owner keeps the old
 * rule, anyone who may reach it.
 */
final readonly class AgentPolicy
{
    public function __construct(private AgentOwners $owners) {}

    /**
     * Whether the actor may change the agent's profile, model and instructions.
     */
    public function update(Actor $actor, Agent $agent): bool
    {
        return Option::fromValue($agent->owner_actor_id)
            ->map(fn (string $owner): bool => $this->owners->ownerIdOf($actor) === $owner)
            ->getOrElse(true);
    }

    /**
     * Whether the actor may delete the agent.
     */
    public function delete(Actor $actor, Agent $agent): bool
    {
        return $this->update($actor, $agent);
    }
}
