<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\MoveProjectStorage;

use App\Engine\Bus\Attributes\Target;
use Domain\Projects\Commands\ProjectCommand;
use Domain\Projects\Models\Project;

/**
 * Copies a project's folder into a volume of its own, compares both and then points the project at the volume.
 */
final readonly class MoveProjectStorageCommand extends ProjectCommand
{
    public function __construct(
        #[Target(Project::class)]
        public string $projectId,
        public string $storageId,
    ) {}
}
