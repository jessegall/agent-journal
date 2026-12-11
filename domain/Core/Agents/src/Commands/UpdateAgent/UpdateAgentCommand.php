<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\UpdateAgent;

use App\Engine\Bus\Attributes\Target;
use Domain\Core\Agents\Commands\AgentCommand;
use Domain\Core\Agents\Data\UpdateAgentData;
use Domain\Core\Agents\Models\Agent;

/**
 * Changes an agent's name.
 */
final readonly class UpdateAgentCommand extends AgentCommand
{
    public function __construct(
        #[Target(Agent::class)]
        public string $agentId,
        public UpdateAgentData $data,
    ) {}
}
