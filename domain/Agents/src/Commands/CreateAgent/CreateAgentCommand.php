<?php

declare(strict_types=1);

namespace Domain\Agents\Commands\CreateAgent;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Attributes\Target;
use Domain\Agents\Commands\AgentCommand;
use Domain\Agents\Data\CreateAgentData;

/**
 * Makes an existing actor an agent, with a name and the next agent number.
 */
final readonly class CreateAgentCommand extends AgentCommand
{
    public function __construct(
        #[AuthenticatedActor]
        public string $actorId,
        #[Target(Actor::class)]
        public string $participantId,
        public CreateAgentData $data,
    ) {}
}
