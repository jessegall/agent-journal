<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\StartStorageInspection;

use App\Engine\Bus\Attributes\Target;
use Domain\Projects\Commands\ProjectCommand;
use Domain\Projects\Models\Project;

/**
 * Has the files of a project checked, outside the request.
 */
final readonly class StartStorageInspectionCommand extends ProjectCommand
{
    public function __construct(
        #[Target(Project::class)]
        public string $projectId,
    ) {}
}
