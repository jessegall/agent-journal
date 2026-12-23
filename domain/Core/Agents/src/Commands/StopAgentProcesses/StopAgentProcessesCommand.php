<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\StopAgentProcesses;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Core\Agents\Commands\AgentCommand;
use Domain\Core\Agents\Models\Agent;

/**
 * Stops every background process of an agent, on request of the agent itself or of one above it. Gives the ids of the
 * processes.
 *
 * @extends AgentCommand<list<string>>
 */
final readonly class StopAgentProcessesCommand extends AgentCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Agent::class)]
        public string $agentId,
    ) {}
}
