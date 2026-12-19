<?php

declare(strict_types=1);

namespace Domain\Projects\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use Domain\Projects\Commands\RecordStorageInspection\RecordStorageInspectionCommand;
use Domain\Projects\Data\RecordStorageInspectionData;
use Domain\Projects\Data\StorageInspectionData;
use Domain\Projects\Dto\FolderInspection;
use Domain\Projects\Enums\ProjectStorageStatus;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectStorage;
use Domain\Projects\Support\FolderInspector;
use Illuminate\Contracts\Queue\ShouldQueue;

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
    public function handle(FolderInspector $inspector, CommandBus $commands): void
    {
        foreach (Project::findById($this->projectId) as $project) {
            $storage = $project->allStorages()->firstWhere('id', $this->storageId);

            if ($storage !== null) {
                $found = $inspector->inspect($storage->asResource());
                $data = RecordStorageInspectionData::new([self::inspectionOf($storage, $found)]);

                $commands->dispatch(new RecordStorageInspectionCommand($project->id, $data));
            }
        }
    }

    /**
     * How the folder stands after the check.
     */
    private static function inspectionOf(ProjectStorage $storage, FolderInspection $found): StorageInspectionData
    {
        if (! $found->isFinished) {
            return StorageInspectionData::of(
                $storage->asResource(),
                ProjectStorageStatus::NotChecked,
                None::create(),
                new Some(__('projects.folder_check.slow')),
            );
        }

        if ($found->faults === []) {
            return StorageInspectionData::of($storage->asResource(), ProjectStorageStatus::Ready, None::create())
                ->withIdentity($found->identity);
        }

        $note = new Some(implode(' ', $found->faults));

        return StorageInspectionData::of($storage->asResource(), ProjectStorageStatus::Refused, None::create(), $note)
            ->withIdentity($found->identity);
    }
}
