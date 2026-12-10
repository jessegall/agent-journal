<?php

declare(strict_types=1);

namespace Domain\Agents\Commands\UpdateAgent;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Attributes\Target;
use Domain\Agents\Commands\AgentCommand;
use Domain\Agents\Data\UpdateAgentData;
use Domain\Agents\Models\Agent;

/**
 * Changes an agent's name.
 */
final readonly class UpdateAgentCommand extends AgentCommand
{
    public function __construct(
        #[AuthenticatedActor]
        public string $actorId,
        #[Target(Agent::class)]
        public string $agentId,
        public UpdateAgentData $data,
    ) {}
}
