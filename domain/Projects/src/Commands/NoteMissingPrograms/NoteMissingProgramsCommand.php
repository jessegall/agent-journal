<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\NoteMissingPrograms;

use App\Engine\Bus\Attributes\Target;
use Domain\Projects\Commands\ProjectCommand;
use Domain\Projects\Models\Project;
use Domain\Projects\Resources\ProjectResource;

/**
 * Notes that the machine of a project's linked folder has no program to run.
 *
 * @extends ProjectCommand<ProjectResource>
 */
final readonly class NoteMissingProgramsCommand extends ProjectCommand
{
    public function __construct(
        #[Target(Project::class)]
        public string $projectId,
    ) {}
}
