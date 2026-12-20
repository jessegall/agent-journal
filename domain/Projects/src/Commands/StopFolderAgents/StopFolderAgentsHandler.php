<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\StopFolderAgents;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Projects\Models\Project;

#[Handles(StopFolderAgentsCommand::class)]
final readonly class StopFolderAgentsHandler extends CommandHandler
{
    /**
     * Takes the key of the agents away from the link.
     */
    public function handle(Project $project): Project
    {
        $project->stopFolderAgents();

        return $project;
    }
}
