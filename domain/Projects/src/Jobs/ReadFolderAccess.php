<?php

declare(strict_types=1);

namespace Domain\Projects\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use Domain\Projects\Commands\RecordStorageInspection\RecordStorageInspectionCommand;
use Domain\Projects\Data\RecordStorageInspectionData;
use Domain\Projects\Data\StorageInspectionData;
use Domain\Projects\Enums\ProjectStorageStatus;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectStorage;
use Domain\Projects\Support\FolderAccessGateway;
use Illuminate\Contracts\Queue\ShouldQueue;
use PhpOption\None;

/**
 * Reads what scripts/folder-access.sh on the server did with the folders that wait for access, and records it.
 */
final class ReadFolderAccess implements BusMessage, ShouldQueue
{
    /**
     * Records the outcome of every waiting folder of each project.
     */
    public function handle(FolderAccessGateway $requests, CommandBus $commands): void
    {
        foreach (Project::query()->get()->load('storages') as $project) {
            $inspections = self::inspectionsOf($project, $requests);

            if ($inspections !== []) {
                $data = RecordStorageInspectionData::from(['inspections' => $inspections]);

                $commands->dispatch(new RecordStorageInspectionCommand($project->id, $data));
            }

            foreach (self::givenStoragesOf($project, $requests) as $storage) {
                dispatch(new InspectFolder($storage->project_id, $storage->id));
            }
        }
    }

    /**
     * What the server did with each folder of the project that waits for access.
     *
     * @param  Project  $project
     * @param  FolderAccessGateway  $requests
     * @return list<StorageInspectionData>
     */
    private static function inspectionsOf(Project $project, FolderAccessGateway $requests): array
    {
        $inspections = [];

        foreach ($project->storages->filter(self::awaitsAccess(...)) as $storage) {
            $inspection = self::inspectionOf($storage, $requests);

            if ($inspection !== null) {
                $inspections[] = $inspection;
            }
        }

        return $inspections;
    }

    /**
     * The folders of the project the server gave access to, which are checked once their waiting state is written.
     *
     * @param  Project  $project
     * @param  FolderAccessGateway  $requests
     * @return list<ProjectStorage>
     */
    private static function givenStoragesOf(Project $project, FolderAccessGateway $requests): array
    {
        $given = [];

        foreach ($project->storages->filter(self::awaitsAccess(...)) as $storage) {
            $outcome = $requests->outcomeOf($storage->id);

            $isGiven = $outcome !== null && $outcome[0]->is(ProjectStorageStatus::Ready);

            if ($isGiven) {
                $given[] = $storage;
            }
        }

        return $given;
    }

    /**
     * Whether the folder still waits for access.
     */
    private static function awaitsAccess(ProjectStorage $storage): bool
    {
        return $storage->awaitsAccess();
    }

    /**
     * What the server did with the folder; null while the script did not handle it and does not wait.
     */
    private static function inspectionOf(ProjectStorage $storage, FolderAccessGateway $requests): StorageInspectionData|null
    {
        $outcome = $requests->outcomeOf($storage->id);

        $isGiven = $outcome !== null && $outcome[0]->is(ProjectStorageStatus::Ready);

        if ($isGiven) {
            return StorageInspectionData::of($storage, ProjectStorageStatus::NotChecked, None::create(), __('projects.access.checking'));
        }

        if ($outcome !== null) {
            return StorageInspectionData::of($storage, $outcome[0], None::create(), $outcome[1]);
        }

        if ($requests->isWaitingForAgents()) {
            return StorageInspectionData::of($storage, $storage->status, None::create(), __('projects.access.waiting_for_agents'));
        }

        return null;
    }
}
