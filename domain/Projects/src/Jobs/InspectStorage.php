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

    /**
     * A project with many volumes takes longer than the worker of the short jobs allows.
     */
    public string $connection = 'long';

    public function __construct(public readonly string $projectId) {}

    /**
     * Checks the project's storage; a project that is gone is left alone.
     */
    public function handle(StorageInspector $inspector, CommandBus $commands): void
    {
        foreach (Project::findById($this->projectId) as $project) {
            $inspections = $project->allStorages()->map->asResource()->map($inspector->inspect(...))->all();
            $data = RecordStorageInspectionData::new(array_values($inspections));

            $commands->dispatch(new RecordStorageInspectionCommand($project->id, $data));
        }
    }
}
