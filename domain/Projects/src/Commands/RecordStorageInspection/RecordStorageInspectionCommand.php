<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\RecordStorageInspection;

use App\Engine\Bus\Attributes\Target;
use Domain\Projects\Commands\ProjectCommand;
use Domain\Projects\Data\RecordStorageInspectionData;
use Domain\Projects\Models\Project;
use Domain\Projects\Resources\ProjectResource;

/**
 * Records what a check found of the files of a project.
 *
 * @extends ProjectCommand<ProjectResource>
 */
final readonly class RecordStorageInspectionCommand extends ProjectCommand
{
    public function __construct(
        #[Target(Project::class)]
        public string $projectId,
        public RecordStorageInspectionData $data,
    ) {}
}
