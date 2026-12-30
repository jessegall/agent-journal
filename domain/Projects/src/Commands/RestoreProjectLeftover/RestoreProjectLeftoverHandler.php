<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\RestoreProjectLeftover;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\Command;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\StagesData;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Engine\Secrets\StagedSeal;
use App\Engine\Secrets\StagedSeals;
use Closure;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Data\LeftoverBackupData;
use Domain\Projects\Data\TestedRestoreData;
use Domain\Projects\Data\WrittenBackupData;
use Domain\Projects\Dto\SealedBackupKey;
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
use Override;

/**
 * @implements StagesData<RestoreProjectLeftoverCommand>
 */
#[Handles(RestoreProjectLeftoverCommand::class)]
final readonly class RestoreProjectLeftoverHandler extends CommandHandler implements StagesData
{
    public function __construct(
        private StagedSeals $seals,
        private BackupKeyReader $keys,
        private VolumeRoomReader $volumes,
        private SharedProjectsFolder $sharedFolder,
    ) {}

    /**
     * The key sealed before the transaction.
     *
     * @param  RestoreProjectLeftoverCommand  $command
     * @return StagedSeal<SealedBackupKey>
     */
    #[Override]
    public function stagedFor(Command $command): StagedSeal
    {
        return $this->seals->of($this->sealFor($command, ?));
    }

    /**
     * The key of the newest backup, sealed anew for the project it is about to be restored as.
     *
     * @param  RestoreProjectLeftoverCommand  $command
     * @param  Closure(string, string): string  $seal
     * @return Option<SealedBackupKey>
     */
    private function sealFor(RestoreProjectLeftoverCommand $command, Closure $seal): Option
    {
        return ProjectLeftover::findById($command->leftoverId)
            ->flatMap($this->newestSealedAnew(?, $seal));
    }

    /**
     * The backup's key, opened and sealed for a new project id.
     *
     * @param  ProjectLeftover  $leftover
     * @param  LeftoverBackupData  $facts
     * @param  Closure(string, string): string  $seal
     * @return SealedBackupKey
     */
    private function sealedAnew(ProjectLeftover $leftover, LeftoverBackupData $facts, Closure $seal): SealedBackupKey
    {
        $key = $this->keys->keyOf($facts->keyReference, $leftover->project_id);
        $projectId = new Project()->newUniqueId();

        return new SealedBackupKey($projectId, $seal($key, RecordReference::to(Project::class, $projectId)->toText()));
    }

    /**
     * The new project, whose files the restore job unpacks after the commit.
     *
     * @param  Actor  $actor
     * @param  ProjectLeftover  $leftover
     * @param  StagedSeal<SealedBackupKey>  $seal
     * @return Generator<int, RestoreBackupIntoVolume|DockNewProject, mixed, Project>
     */
    public function handle(Actor $actor, ProjectLeftover $leftover, StagedSeal $seal): Generator
    {
        $facts = $leftover->newestBackup()->getOrThrow(ProjectRefused::backupUnsaved());
        $sealed = $seal->take()->get();
        $data = CreateProjectData::new($leftover->project_name);
        $folders = $this->sharedFolder->availability();

        $project = Project::create($actor, $folders, $data, new Some($sealed->projectId));
        $operation = $this->restoreOf($project);

        $this->adoptBackup($project, $operation, $facts, $sealed->reference);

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
     * Writes the deleted project's backup down as a backup of the new project, with its key sealed anew, restored by the
     * operation.
     */
    private function adoptBackup(
        Project $project,
        StorageOperation $operation,
        LeftoverBackupData $facts,
        string $keyReference,
    ): void {
        $storage = $project->getStorage($operation->storage_id);
        $backup = $project->addBackup($storage, $operation);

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

    /**
     * The key of the newest backup of the leftover, sealed for a new project.
     *
     * @param  ProjectLeftover  $leftover
     * @param  Closure(string, string): string  $seal
     * @return Option<SealedBackupKey>
     */
    private function newestSealedAnew(ProjectLeftover $leftover, Closure $seal): Option
    {
        return $leftover->newestBackup()->map($this->sealedAnew($leftover, ?, $seal));
    }
}
