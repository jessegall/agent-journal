<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Listeners;

use App\Events\ActorRetired;
use Domain\Core\Agents\AgentActorType;

/**
 * No longer remembers an actor as an agent once it is gone.
 */
final readonly class ForgetRetiredAgent
{
    public function __construct(private AgentActorType $agents) {}

    /**
     * Forgets the actor.
     */
    public function handle(ActorRetired $retired): void
    {
        $this->agents->forget($retired->actorId);
    }
}
