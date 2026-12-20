<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\AllowFolderAgents;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Projects\Models\Project;

#[Handles(AllowFolderAgentsCommand::class)]
final readonly class AllowFolderAgentsHandler extends CommandHandler
{
    /**
     * Gives the link a key for agents, with which its machine fetches their work.
     */
    public function handle(Project $project): Project
    {
        $project->allowFolderAgents();

        return $project;
    }
}
