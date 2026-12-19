<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\GrantProjectDocker;

use App\Engine\Bus\Attributes\Child;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectStorage;
use Domain\Projects\Resources\FolderDockerResource;

/**
 * Makes the container of an actor's agent the live writer of its project folder's own Docker.
 *
 * @extends Command<FolderDockerResource>
 */
final readonly class GrantProjectDockerCommand extends Command
{
    public function __construct(
        #[Target(Project::class)]
        public string $projectId,
        #[Child(ProjectStorage::class)]
        public string $storageId,
        public string $containerId,
        public string $actorId,
    ) {}
}
