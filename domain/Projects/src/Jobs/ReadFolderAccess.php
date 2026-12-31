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
use Illuminate\Database\Eloquent\Collection;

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

        ProjectStorage::queryUnder(Project::query())->folder()->waitingForAccess()
            ->chunkById(100, static function (Collection $folders) use ($outcomes, $commands, $jobs): void {
                foreach ($folders->groupBy('project_id') as $projectId => $storages) {
                    self::recordOutcomesOf($projectId, $storages, $outcomes, $commands, $jobs);
                }
            });
    }

    /**
     * Writes down that each folder the owner has to say yes to again waits for access.
     */
    private static function awaitAccessAgain(FolderAccessReading $outcomes, CommandBus $commands): void
    {
        if ($outcomes->unconfirmedIds === []) {
            return;
        }

        foreach (array_chunk($outcomes->unconfirmedIds, 100) as $ids) {
            $folders = ProjectStorage::queryUnder(Project::query())->folder()->whereKey($ids)->get();

            foreach ($folders->groupBy('project_id') as $projectId => $storages) {
                $inspections = $storages->reject(static fn (ProjectStorage $storage): bool => $storage->awaitsAccess())
                    ->map(self::confirmationOf(...))->values()->all();

                if ($inspections !== []) {
                    $data = RecordStorageInspectionData::new($inspections);

                    $commands->dispatch(new RecordStorageInspectionCommand($projectId, $data));
                }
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
     *
     * @param  string  $projectId
     * @param  Collection<int, ProjectStorage>  $storages
     * @param  FolderAccessReading  $outcomes
     * @param  CommandBus  $commands
     * @param  Dispatcher  $jobs
     * @return void
     */
    private static function recordOutcomesOf(
        string $projectId,
        Collection $storages,
        FolderAccessReading $outcomes,
        CommandBus $commands,
        Dispatcher $jobs,
    ): void {
        $inspections = [];
        $given = [];

        foreach ($storages as $storage) {
            foreach ($outcomes->inspectionOf($storage) as $inspection) {
                $inspections[] = $inspection;
            }

            if ($outcomes->isGiven($storage->id)) {
                $given[] = $storage;
            }
        }

        if ($inspections !== []) {
            $data = RecordStorageInspectionData::new($inspections);

            $commands->dispatch(new RecordStorageInspectionCommand($projectId, $data));
        }

        foreach ($given as $storage) {
            $jobs->dispatch(new InspectFolder($projectId, $storage->id));
        }
    }
}
