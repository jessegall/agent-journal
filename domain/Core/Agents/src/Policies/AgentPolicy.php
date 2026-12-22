<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Policies;

use App\Engine\Actors\Contracts\Actor;
use Domain\Core\Agents\Models\Agent;
use PhpOption\Option;

/**
 * Who may change an agent: its owner, or an agent working for that owner. An agent without an owner keeps the old
 * rule, anyone who may reach it.
 */
final class AgentPolicy
{
    /**
     * Whether the actor may change the agent's profile, model and instructions.
     */
    public function update(Actor $actor, Agent $agent): bool
    {
        return Option::fromValue($agent->owner_actor_id)
            ->map(fn (string $owner): bool => $this->ownerOf($actor) === $owner)
            ->getOrElse(true);
    }

    /**
     * The person the actor works for: an agent's owner, otherwise the actor itself.
     */
    private function ownerOf(Actor $actor): string
    {
        return Agent::query()->where('actor_id', $actor->actorId())->option()
            ->flatMap(static fn (Agent $agent): Option => Option::fromValue($agent->owner_actor_id))
            ->getOrElse($actor->actorId());
    }
}
