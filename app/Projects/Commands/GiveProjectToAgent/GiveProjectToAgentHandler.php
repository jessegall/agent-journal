<?php

declare(strict_types=1);

namespace App\Projects\Commands\GiveProjectToAgent;

use App\Agents\AgentProjectAssignment;
use App\Agents\Models\Agent;
use App\Bus\Contracts\CommandHandler;

/**
 * Locks the agent, then it works in the project too, in the mode given, beside the projects it already has; a project
 * without a ready folder is refused.
 */
final readonly class GiveProjectToAgentHandler implements CommandHandler
{
    public function __construct(private AgentProjectAssignment $assignment) {}

    public function handle(GiveProjectToAgentCommand $command): void
    {
        $agent = Agent::findLockedForPlacement($command->agentId);

        $this->assignment->give($agent, $command->projectId, $command->mode);
    }
}
