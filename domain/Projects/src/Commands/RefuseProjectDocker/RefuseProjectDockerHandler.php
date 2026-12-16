<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\RefuseProjectDocker;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectDockerStore;

#[Handles(RefuseProjectDockerCommand::class)]
final readonly class RefuseProjectDockerHandler extends CommandHandler
{
    /**
     * Marks the folder's store refused, made the first time, so the project's page can say why.
     */
    public function handle(RefuseProjectDockerCommand $command, Project $project): ProjectDockerStore
    {
        $storage = $project->getStorage($command->storageId);

        return $project->refuseDocker($storage);
    }
}
