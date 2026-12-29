<?php

declare(strict_types=1);

namespace Domain\Projects\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Attributes\RunEvery;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use Domain\Projects\Commands\RecordStorageInspection\RecordStorageInspectionCommand;
use Domain\Projects\Data\RecordStorageInspectionData;
use Domain\Projects\Data\StorageInspectionData;
use Domain\Projects\Dto\FolderAccessReading;
use Domain\Projects\Enums\ProjectStorageStatus;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectStorage;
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
     * folder, and checks each folder the server gave. A folder that waits for a yes again waits for access.
     */
    public function handle(FolderAccessGateway $requests, CommandBus $commands, Dispatcher $jobs): void
    {
        $outcomes = $requests->outcomes();

        self::awaitAccessAgain($outcomes, $commands);

        foreach (Project::query()->havingFoldersAwaitingAccess()->get()->load('foldersAwaitingAccess') as $project) {
            self::recordOutcomesOf($project, $outcomes, $commands, $jobs);
        }
    }

    /**
     * Writes down that each folder the owner has to say yes to again waits for access.
     */
    private static function awaitAccessAgain(FolderAccessReading $outcomes, CommandBus $commands): void
    {
        if ($outcomes->unconfirmedIds === []) {
            return;
        }

        foreach (Project::query()->havingFolderStorages()->get()->load('folderStorages') as $project) {
            $inspections = $project->folderStorages
                ->filter(static fn (ProjectStorage $storage): bool => $outcomes->isUnconfirmed($storage->id))
                ->reject(static fn (ProjectStorage $storage): bool => $storage->awaitsAccess())
                ->map(self::confirmationOf(...))
                ->values()
                ->all();

            if ($inspections !== []) {
                $data = RecordStorageInspectionData::new($inspections);

                $commands->dispatch(new RecordStorageInspectionCommand($project->id, $data));
            }
        }
    }

    /**
     * The inspection that has the folder wait for the owner's yes.
     */
    private static function confirmationOf(ProjectStorage $storage): StorageInspectionData
    {
        return StorageInspectionData::of(
            $storage->asResource(),
            ProjectStorageStatus::WaitingForAccess,
            None::create(),
            new Some(__('projects.access.confirm_again')),
        );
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
