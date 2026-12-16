<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\GrantProjectDocker;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectDockerStore;

#[Handles(GrantProjectDockerCommand::class)]
final readonly class GrantProjectDockerHandler extends CommandHandler
{
    /**
     * Gives the folder's store, made the first time, to the container.
     */
    public function handle(GrantProjectDockerCommand $command, Project $project): ProjectDockerStore
    {
        $storage = $project->getStorage($command->storageId);

        return $project->grantDocker($storage, $command->containerId, $command->actorId);
    }
}
