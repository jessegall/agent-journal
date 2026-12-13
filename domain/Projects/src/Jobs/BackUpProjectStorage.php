<?php

declare(strict_types=1);

namespace Domain\Projects\Jobs;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Docker\Data\VolumeInspectionData;
use App\Engine\Secrets\Contracts\SecretStorage;
use App\Engine\Secrets\Exceptions\SecretKeyMissing;
use App\Engine\Secrets\Exceptions\SecretServiceUnreachable;
use Domain\Projects\Commands\ConfirmProjectBackup\ConfirmProjectBackupCommand;
use Domain\Projects\Data\ConfirmProjectBackupData;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Exceptions\StorageWorkWaiting;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\StorageLock;
use Domain\Projects\Models\StorageOperation;
use Domain\Projects\Support\FolderSourceResolver;
use Domain\Projects\Support\ProjectBackupRunner;
use Illuminate\Container\Container;
use Override;
use PhpOption\None;
use PhpOption\Option;

/**
 * Backs up the project's own folder: an encrypted archive of every file in the backups folder, whose key is sealed in the
 * credentials container and never kept beside it.
 */
final class BackUpProjectStorage extends StorageJob
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->waitForWriters(...),
            $this->writeBackup(...),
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
