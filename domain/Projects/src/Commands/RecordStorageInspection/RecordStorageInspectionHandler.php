<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\RecordStorageInspection;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Projects\Data\RecordStorageInspectionData;
use Domain\Projects\Models\Project;

#[Handles(RecordStorageInspectionCommand::class)]
final readonly class RecordStorageInspectionHandler extends CommandHandler
{
    /**
     * Records the checks on the project.
     */
    public function handle(Project $project, RecordStorageInspectionData $data): Project
    {
        $project->recordInspections($data);

        return $project;
    }
}
