<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\RefuseProjectDocker;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Projects\Models\FolderDocker;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectStorage;

#[Handles(RefuseProjectDockerCommand::class)]
final readonly class RefuseProjectDockerHandler extends CommandHandler
{
    /**
     * Marks the folder's store refused, made the first time, so the project's page can say why.
     */
    public function handle(Project $project, ProjectStorage $storage): FolderDocker
    {
        return $project->refuseDocker($storage);
    }
}
