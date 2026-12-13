<?php

declare(strict_types=1);

namespace Domain\Projects\Jobs;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Docker\Data\VolumeInspectionData;
use App\Engine\Secrets\Contracts\SecretStorage;
use App\Engine\Secrets\Exceptions\SecretKeyMissing;
use App\Engine\Secrets\Exceptions\SecretServiceUnreachable;
use App\Engine\Secrets\Exceptions\SecretUnreadable;
use Domain\Projects\Commands\ConfirmProjectBackup\ConfirmProjectBackupCommand;
use Domain\Projects\Commands\UpdateProjectBackup\UpdateProjectBackupCommand;
use Domain\Projects\Data\ConfirmProjectBackupData;
use Domain\Projects\Data\UpdateProjectBackupData;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Exceptions\StorageWorkWaiting;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectBackup;
use Domain\Projects\Models\StorageLock;
use Domain\Projects\Models\StorageOperation;
use Domain\Projects\Support\FolderSourceResolver;
use Domain\Projects\Support\ProjectBackupRunner;
use Illuminate\Container\Container;
use Override;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;
use Spatie\LaravelData\Optional;

/**
 * Backs up the project's own folder: an encrypted archive of every file in the backups folder, whose key is sealed in the
 * credentials container and never kept beside it.
 */
final class BackUpProjectStorage extends StorageJob
{
    /**
     * How far a backup came once it is written and its restore is tested.
     */
    public const int TESTING_PROGRESS = 2;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->waitForWriters(...),
            $this->writeBackup(...),
            $this->testRestore(...),
        ];
    }

    /**
     * Waits while an agent writes in the folder; once none does, no agent may start writing until the backup is done.
     *
     * @return Option<VolumeInspectionData>
     */
    private function waitForWriters(Project $project, StorageOperation $operation): Option
    {
        $storage = $project->getStorage($operation->storage_id);
        $writer = StorageLock::query()->heldNear($storage->location, $storage->identity)->option();

        foreach ($writer as $lock) {
            throw StorageWorkWaiting::forWriter($lock->holder_name);
        }

        return None::create();
    }

    /**
     * Writes the backup, seals its key and keeps where it lies.
     *
     * @return Option<VolumeInspectionData>
     */
    private function writeBackup(Project $project, StorageOperation $operation): Option
    {
        $backup = $project->firstBackupsOfOperation($operation->id)->getOrThrow(ProjectRefused::backupUnsaved());
        $storage = $project->getStorage($operation->storage_id);
        $source = self::container(FolderSourceResolver::class)->sourceOf($storage);
        $report = self::container(ProjectBackupRunner::class)->backUp($source, $backup->id);

        $report->assertWritten();

        $data = ConfirmProjectBackupData::from([
            'location' => $report->location(),
            'digest' => $report->digest(),
            'keyReference' => self::sealed($report->key(), $project->id),
            'disk' => $report->disk(),
        ]);

        self::container(CommandBus::class)->dispatch(new ConfirmProjectBackupCommand($project->id, $backup->id, $data));

        return None::create();
    }

    /**
     * Restores the backup once into a new volume, compares it with the folder and keeps whether all came back equal.
     *
     * @return Option<VolumeInspectionData>
     */
    private function testRestore(Project $project, StorageOperation $operation): Option
    {
        $backup = $project->firstBackupsOfOperation($operation->id)->getOrThrow(ProjectRefused::backupUnsaved());
        $fault = self::restoreFaultOf($project, $backup);

        $data = UpdateProjectBackupData::from([
            'isRestoreTested' => $fault->isEmpty(),
            'restoreFault' => $fault->getOrElse(Optional::create()),
        ]);

        self::container(CommandBus::class)->dispatch(new UpdateProjectBackupCommand($project->id, $backup->id, $data));

        return None::create();
    }

    /**
     * Why the backup could not be restored equal; none when every file came back as it is in the folder.
     *
     * @return Option<string>
     */
    private static function restoreFaultOf(Project $project, ProjectBackup $backup): Option
    {
        $storage = $project->getStorage($backup->storage_id);
        $source = self::container(FolderSourceResolver::class)->sourceOf($storage);
        $keyReference = $backup->key_reference->getOrThrow(ProjectRefused::backupUnsaved());

        try {
            $key = self::container(SecretStorage::class)->open($keyReference, "project:{$project->id}");
        } catch (SecretServiceUnreachable|SecretUnreadable) {
            return new Some(__('projects.back_up_project_storage.restore_key_missing'));
        }

        $report = self::container(ProjectBackupRunner::class)->testRestore($source, $backup->asResource(), $key);

        return $report->restoreFault();
    }

    /**
     * The reference of the key sealed in the credentials container; a refusal when it cannot be kept there.
     */
    private static function sealed(string $key, string $projectId): string
    {
        try {
            return self::container(SecretStorage::class)->seal($key, "project:{$projectId}");
        } catch (SecretKeyMissing|SecretServiceUnreachable $failure) {
            throw ProjectRefused::backupKeyMissing($failure);
        }
    }

    /**
     * The class of the container.
     *
     * @template TClass of object
     *
     * @param  class-string<TClass>  $class
     * @return TClass
     */
    private static function container(string $class): object
    {
        return Container::getInstance()->make($class);
    }
}
