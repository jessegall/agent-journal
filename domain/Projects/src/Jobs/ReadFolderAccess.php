<?php

declare(strict_types=1);

namespace Domain\Projects\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Attributes\RunEvery;
use Domain\Projects\Commands\RecordStorageInspection\RecordStorageInspectionCommand;
use Domain\Projects\Data\RecordStorageInspectionData;
use Domain\Projects\Dto\FolderAccessReading;
use Domain\Projects\Models\Project;
use Domain\Projects\Support\FolderAccessGateway;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Reads what scripts/folder-access.sh on the server did with the folders that wait for access, and records it.
 */
#[RunEvery(1)]
final class ReadFolderAccess implements BusMessage, ShouldQueue
{
    /**
     * Records the outcome of every waiting folder, reading the script's files once and only the projects with such a
     * folder, and checks each folder the server gave.
     */
    public function handle(FolderAccessGateway $requests, CommandBus $commands, Dispatcher $jobs): void
    {
        $outcomes = $requests->outcomes();

        foreach (Project::query()->havingFoldersAwaitingAccess()->get()->load('foldersAwaitingAccess') as $project) {
            self::recordOutcomesOf($project, $outcomes, $commands, $jobs);
        }
    }

    /**
     * Writes down what the server did with each waiting folder of the project, and checks each folder it gave once that
     * is written.
     */
    private static function recordOutcomesOf(
        Project $project,
        FolderAccessReading $outcomes,
        CommandBus $commands,
        Dispatcher $jobs,
    ): void {
        $inspections = [];
        $given = [];

        foreach ($project->foldersAwaitingAccess as $storage) {
            foreach ($outcomes->inspectionOf($storage) as $inspection) {
                $inspections[] = $inspection;
            }

            if ($outcomes->isGiven($storage->id)) {
                $given[] = $storage;
            }
        }

        if ($inspections !== []) {
            $data = RecordStorageInspectionData::new($inspections);

            $commands->dispatch(new RecordStorageInspectionCommand($project->id, $data));
        }

        foreach ($given as $storage) {
            $jobs->dispatch(new InspectFolder($project->id, $storage->id));
        }
    }
}
