<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\DeleteAgent;

use App\Engine\Bus\Attributes\Target;
use Domain\Core\Agents\Commands\AgentCommand;
use Domain\Core\Agents\Data\DeleteAgentData;
use Domain\Core\Agents\Models\Agent;

/**
 * Deletes an agent; its actor stays.
 *
 * @extends AgentCommand<null>
 */
final readonly class DeleteAgentCommand extends AgentCommand
{
    public function __construct(
        #[Target(Agent::class)]
        public string $agentId,
        public DeleteAgentData $data,
    ) {}
}
