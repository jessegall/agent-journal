<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\AddProjectFolderAgent;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Projects\Models\Project;

#[Handles(AddProjectFolderAgentCommand::class)]
final readonly class AddProjectFolderAgentHandler extends CommandHandler
{
    /**
     * Adds the agent to those that work in the project's linked folder.
     */
    public function handle(Project $project, Actor $actor): Project
    {
        $project->addFolderAgent($actor);

        return $project;
    }
}
