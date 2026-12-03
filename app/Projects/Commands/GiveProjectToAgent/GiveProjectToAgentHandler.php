<?php

declare(strict_types=1);

namespace App\Projects\Commands\GiveProjectToAgent;

use App\Agents\Models\Agent;
use App\Bus\Contracts\CommandHandler;
use App\Projects\Exceptions\ProjectFolderRefused;
use App\Projects\Models\ProjectFolder;

/**
 * Locks the agent and the project's folder, then the agent works in that folder in the mode given; a project without
 * an exported folder is refused.
 */
final readonly class GiveProjectToAgentHandler implements CommandHandler
{
    public function handle(GiveProjectToAgentCommand $command): void
    {
        $agent = Agent::findLockedForPlacement($command->agentId);

        $folder = ProjectFolder::findLockedDestination($command->projectId)
            ?? throw ProjectFolderRefused::notReady($command->projectId);

        $agent->workInFolder($folder, $command->mode);
    }
}
