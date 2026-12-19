<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\RefuseProjectDocker;

use App\Engine\Bus\Attributes\Child;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectStorage;
use Domain\Projects\Resources\FolderDockerResource;

/**
 * Records that a folder's own Docker did not start because the folder holds a journal link key its Docker could reach.
 *
 * @extends Command<FolderDockerResource>
 */
final readonly class RefuseProjectDockerCommand extends Command
{
    public function __construct(
        #[Target(Project::class)]
        public string $projectId,
        #[Child(ProjectStorage::class)]
        public string $storageId,
    ) {}
}
