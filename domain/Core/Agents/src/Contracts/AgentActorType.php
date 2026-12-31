<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Contracts;

use App\Engine\Actors\Contracts\ActorType;
use Domain\Core\Agents;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Container\Attributes\Scoped;

/**
 * The type of actor that an agent is.
 */
#[Scoped]
#[Bind(Agents\AgentActorType::class)]
interface AgentActorType extends ActorType
{
    /**
     * Whether the actor with the id is an agent, for one that is not read.
     */
    public function includesId(string $actorId): bool;
}
