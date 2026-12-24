<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\RestoreProjectLeftover;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Records\RecordReference;
use App\Engine\Secrets\Contracts\SecretStorage;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Data\LeftoverBackupData;
use Domain\Projects\Data\TestedRestoreData;
use Domain\Projects\Data\WrittenBackupData;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Jobs\DockNewProject;
use Domain\Projects\Jobs\RestoreBackupIntoVolume;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectLeftover;
use Domain\Projects\Models\StorageOperation;
use Domain\Projects\Support\BackupKeyReader;
use Domain\Projects\Support\SharedProjectsFolder;
use Domain\Projects\Support\VolumeRoomReader;
use Generator;

#[Handles(RestoreProjectLeftoverCommand::class)]
final readonly class RestoreProjectLeftoverHandler extends CommandHandler
{
    public function __construct(
        private SecretStorage $secrets,
        private BackupKeyReader $keys,
        private VolumeRoomReader $volumes,
        private SharedProjectsFolder $sharedFolder,
    ) {}

    /**
     * The new project, whose files the restore job unpacks after the commit.
     *
     * @param  Actor  $actor
     * @param  ProjectLeftover  $leftover
     * @return Generator<int, RestoreBackupIntoVolume|DockNewProject, mixed, Project>
     */
    public function handle(Actor $actor, ProjectLeftover $leftover): Generator
    {
        $facts = $leftover->newestBackup()->getOrThrow(ProjectRefused::backupUnsaved());
        $key = $this->keys->keyOf($facts->keyReference, $leftover->project_id);
        $data = CreateProjectData::new($leftover->project_name);

        $project = Project::create($actor, $this->sharedFolder->availability(), $data);
        $operation = $this->restoreOf($project);

        $this->adoptBackup($project, $operation, $facts, $key);

        yield new RestoreBackupIntoVolume($project->id, $operation->id);
        yield new DockNewProject($project->id);

        return $project;
    }

    /**
     * The work that restores the backup into the new project's first volume, keeping the room it needs.
     */
    private function restoreOf(Project $project): StorageOperation
    {
        return $project->startRestoreAsFiles($this->volumes->room());
    }

    /**
     * Writes the deleted project's backup down as a backup of the new project, its key sealed anew, restored by the
     * operation.
     */
    private function adoptBackup(
        Project $project,
        StorageOperation $operation,
        LeftoverBackupData $facts,
        string $key,
    ): void {
        $storage = $project->getStorage($operation->storage_id);
        $backup = $project->addBackup($storage, $operation);
        $keyReference = $this->secrets->seal($key, RecordReference::of($project)->toText());

        $written = WrittenBackupData::from([
            'location' => $facts->location,
            'digest' => $facts->digest,
            'keyReference' => $keyReference,
            'disk' => $facts->disk,
        ]);

        $backup->markWritten($project, $written);
        $backup->markTested($project, TestedRestoreData::from(['isRestoreTested' => $facts->isRestoreTested]));

        $backup->restoreWith($project, $operation);
    }
}
