<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\DeleteProject;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Projects\Models\Project;

#[Handles(DeleteProjectCommand::class)]
final readonly class DeleteProjectHandler extends CommandHandler
{
    /**
     * Deletes the project.
     */
    public function handle(Project $project): void
    {
        $project->delete();
    }
}
