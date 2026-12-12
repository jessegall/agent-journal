<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Listeners;

use Domain\Core\Actors\ActorsStore;
use Domain\Core\Actors\Data\UpdateActorData;
use Domain\Core\Agents\Events\AgentCreated;
use Domain\Core\Agents\Events\AgentUpdated;

/**
 * Gives an agent's actor the agent's name whenever the agent is created or renamed.
 */
final readonly class UpdateActorName
{
    public function __construct(private ActorsStore $actors) {}

    /**
     * Sends the agent's name to its actor.
     */
    public function handle(AgentCreated|AgentUpdated $event): void
    {
        $this->actors->update($event->actorId, UpdateActorData::from(['name' => $event->name]));
    }
}
