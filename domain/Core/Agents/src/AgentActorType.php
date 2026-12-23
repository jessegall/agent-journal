<?php

declare(strict_types=1);

namespace Domain\Core\Agents;

use App\Engine\Actors\Attributes\ActorKey;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorType;
use Domain\Core\Agents\Models\Agent;
use Override;

/**
 * The type of actor that an agent is.
 */
#[ActorKey('Agent')]
final readonly class AgentActorType implements ActorType
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function includes(Actor $actor): bool
    {
        return $this->includesId($actor->actorId());
    }

    /**
     * Whether the actor with the id is an agent, for one that is not read.
     */
    public function includesId(string $actorId): bool
    {
        return Agent::query()->forActorIds([$actorId])->exists();
    }
}
