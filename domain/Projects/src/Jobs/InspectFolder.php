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
use Illuminate\Container\Container;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Checks a connected folder before anything uses it, and records what it found in plain words.
 */
final class InspectFolder implements BusMessage, ShouldQueue
{
    public int $tries = 1;

    /**
     * A check that builds its image first takes longer than the worker of the short jobs allows.
     */
    public string $connection = 'long';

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
            foreach ($project->getStorages([$this->storageId]) as $storage) {
                $found = $inspector->inspect($storage->asResource());
                $data = RecordStorageInspectionData::new([self::inspectionOf($storage, $found)]);

                $commands->dispatch(new RecordStorageInspectionCommand($project->id, $data));
            }
        }
    }

    /**
     * Says that the folder is not checked when the check broke off, so it never looks as if it still goes on.
     */
    public function failed(): void
    {
        $commands = Container::getInstance()->make(CommandBus::class);

        foreach (Project::findById($this->projectId) as $project) {
            foreach ($project->getStorages([$this->storageId]) as $storage) {
                $unchecked = self::uncheckedOf($storage, __('projects.folder_check.broke_off'));
                $data = RecordStorageInspectionData::new([$unchecked]);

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
            return self::uncheckedOf($storage, __('projects.folder_check.slow'));
        }

        if ($found->faults === []) {
            return StorageInspectionData::of($storage->asResource(), ProjectStorageStatus::Ready, None::create())
                ->withIdentity($found->identity);
        }

        $note = new Some(implode(' ', $found->faults));

        return StorageInspectionData::of($storage->asResource(), ProjectStorageStatus::Refused, None::create(), $note)
            ->withIdentity($found->identity);
    }

    /**
     * The folder as not checked, with why.
     */
    private static function uncheckedOf(ProjectStorage $storage, string $reason): StorageInspectionData
    {
        return StorageInspectionData::of(
            $storage->asResource(),
            ProjectStorageStatus::NotChecked,
            None::create(),
            new Some($reason),
        );
    }
}
