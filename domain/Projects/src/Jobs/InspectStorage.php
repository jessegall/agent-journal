<?php

declare(strict_types=1);

namespace Domain\Projects\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use Domain\Projects\Commands\RecordStorageInspection\RecordStorageInspectionCommand;
use Domain\Projects\Data\RecordStorageInspectionData;
use Domain\Projects\Models\Project;
use Domain\Projects\Support\StorageInspector;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Looks at every folder and volume of a project and records what it found.
 */
final class InspectStorage implements BusMessage, ShouldQueue
{
    public int $tries = 1;

    public function __construct(public readonly string $projectId) {}

    /**
     * Checks the project's storage; a project that is gone is left alone.
     */
    public function handle(StorageInspector $inspector, CommandBus $commands): void
    {
        foreach (Project::findById($this->projectId) as $project) {
            $inspections = array_map($inspector->inspect(...), $project->allStorages()->all());
            $data = RecordStorageInspectionData::from(['inspections' => array_values($inspections)]);

            $commands->dispatch(new RecordStorageInspectionCommand($project->id, $data));
        }
    }
}
