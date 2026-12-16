<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\ReleaseProjectDocker;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectDockerStore;

#[Handles(ReleaseProjectDockerCommand::class)]
final readonly class ReleaseProjectDockerHandler extends CommandHandler
{
    /**
     * Releases every store the container held; their data stays.
     */
    public function handle(ReleaseProjectDockerCommand $command): void
    {
        foreach (ProjectDockerStore::queryUnder(Project::query())->heldBy($command->containerId)->get() as $store) {
            $store->release($command->containerId);
        }
    }
}
