<?php

declare(strict_types=1);

namespace Domain\Agents\Commands\DeleteAgent;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Attributes\Target;
use Domain\Agents\Commands\AgentCommand;
use Domain\Agents\Models\Agent;

/**
 * Deletes an agent; its actor stays.
 */
final readonly class DeleteAgentCommand extends AgentCommand
{
    public function __construct(
        #[AuthenticatedActor]
        public string $actorId,
        #[Target(Agent::class)]
        public string $agentId,
    ) {}
}
