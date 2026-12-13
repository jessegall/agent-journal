<?php

declare(strict_types=1);

namespace Domain\Projects\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use Domain\Projects\Commands\RecordStorageInspection\RecordStorageInspectionCommand;
use Domain\Projects\Data\RecordStorageInspectionData;
use Domain\Projects\Data\StorageInspectionData;
use Domain\Projects\Dtos\FolderInspection;
use Domain\Projects\Enums\ProjectStorageStatus;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectStorage;
use Domain\Projects\Support\FolderInspector;
use Illuminate\Container\Attributes\Config;
use Illuminate\Contracts\Queue\ShouldQueue;
use PhpOption\None;

/**
 * Checks a connected folder before anything uses it, and records what it found in plain words.
 */
final class InspectFolder implements BusMessage, ShouldQueue
{
    public int $tries = 1;

    public function __construct(
        public readonly string $projectId,
        public readonly string $storageId,
    ) {}

    /**
     * Checks the folder; a project or folder that is gone is left alone.
     */
    public function handle(FolderInspector $inspector, CommandBus $commands, #[Config('journal.projects.host_folder')] string|null $sharedFolder = null): void
    {
        foreach (Project::findById($this->projectId) as $project) {
            $storage = $project->allStorages()->firstWhere('id', $this->storageId);

            if ($storage !== null) {
                $found = $inspector->inspect(self::sourceOf($storage, $sharedFolder));
                $data = RecordStorageInspectionData::from(['inspections' => [self::inspectionOf($storage, $found)]]);

                $commands->dispatch(new RecordStorageInspectionCommand($project->id, $data));
            }
        }
    }

    /**
     * Where the agents' Docker finds the folder: as it is inside the shared projects folder, or else where it was given.
     */
    private static function sourceOf(ProjectStorage $storage, string|null $sharedFolder = null): string
    {
        $isShared = $sharedFolder !== null && $sharedFolder !== '' && str_starts_with($storage->location, "{$sharedFolder}/");

        if ($isShared) {
            return $storage->location;
        }

        return "/srv/journal/project-exports/{$storage->id}";
    }

    /**
     * How the folder stands after the check.
     */
    private static function inspectionOf(ProjectStorage $storage, FolderInspection $found): StorageInspectionData
    {
        if (! $found->isFinished) {
            return StorageInspectionData::of($storage, ProjectStorageStatus::NotChecked, None::create(), __('projects.folder_check.slow'));
        }

        $status = $found->faults === [] ? ProjectStorageStatus::Ready : ProjectStorageStatus::Refused;
        $note = implode(' ', $found->faults);

        return StorageInspectionData::of($storage, $status, None::create(), $note)->withIdentity($found->identity);
    }
}
