<?php

declare(strict_types=1);

namespace Domain\Projects\Jobs;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Engine\Secrets\Contracts\SecretStorage;
use App\Engine\Secrets\Exceptions\SecretKeyMissing;
use App\Engine\Secrets\Exceptions\SecretServiceUnreachable;
use App\Engine\Secrets\Exceptions\SecretUnreadable;
use Domain\Projects\Data\StorageStepResultData;
use Domain\Projects\Data\TestedRestoreData;
use Domain\Projects\Data\WrittenBackupData;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectBackup;
use Domain\Projects\Models\StorageOperation;
use Domain\Projects\Support\FolderSourceResolver;
use Domain\Projects\Support\ProjectBackupRunner;
use Override;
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
        return [$this->waitForWriters(...), $this->writeBackup(...), $this->testRestore(...)];
    }

    /**
     * Writes the backup, seals its key and keeps where it lies.
     */
    private function writeBackup(
        Project $project,
        StorageOperation $operation,
        FolderSourceResolver $folders,
        ProjectBackupRunner $backups,
        SecretStorage $secrets,
    ): StorageStepResultData {
        $backup = $project->firstBackupsOfOperation($operation->id)->getOrThrow(ProjectRefused::backupUnsaved());
        $storage = $project->getStorage($operation->storage_id);
        $source = $folders->sourceOf($storage->asResource());
        $report = $backups->backUp($source, $backup->id);

        $report->assertWritten();

        $written = WrittenBackupData::from([
            'location' => $report->location(),
            'digest' => $report->digest(),
            'keyReference' => self::sealed($report->key(), $project->id, $secrets),
            'disk' => $report->disk(),
        ]);

        return StorageStepResultData::ofWrittenBackup($written);
    }

    /**
     * Restores the backup once into a new volume, compares it with the folder and keeps whether all came back equal.
     */
    private function testRestore(
        Project $project,
        StorageOperation $operation,
        FolderSourceResolver $folders,
        ProjectBackupRunner $backups,
        SecretStorage $secrets,
    ): StorageStepResultData {
        $backup = $project->firstBackupsOfOperation($operation->id)->getOrThrow(ProjectRefused::backupUnsaved());
        $fault = self::restoreFaultOf($project, $backup, $folders, $backups, $secrets);

        $tested = TestedRestoreData::from([
            'isRestoreTested' => $fault->isEmpty(),
            'restoreFault' => $fault->getOrElse(Optional::create()),
        ]);

        return StorageStepResultData::ofTestedRestore($tested);
    }

    /**
     * Why the backup could not be restored equal; none when every file came back as it is in the folder.
     *
     * @param  Project  $project
     * @param  ProjectBackup  $backup
     * @param  FolderSourceResolver  $folders
     * @param  ProjectBackupRunner  $backups
     * @param  SecretStorage  $secrets
     * @return Option<string>
     */
    private static function restoreFaultOf(
        Project $project,
        ProjectBackup $backup,
        FolderSourceResolver $folders,
        ProjectBackupRunner $backups,
        SecretStorage $secrets,
    ): Option {
        $storage = $project->getStorage($backup->storage_id);
        $source = $folders->sourceOf($storage->asResource());
        $keyReference = $backup->key_reference->getOrThrow(ProjectRefused::backupUnsaved());

        try {
            $key = $secrets->open($keyReference, RecordReference::of($project)->toText());
        } catch (SecretServiceUnreachable|SecretUnreadable) {
            return new Some(__('projects.back_up_project_storage.restore_key_missing'));
        }

        $report = $backups->testRestore($source, $backup->asResource(), $key);

        return $report->restoreFault();
    }

    /**
     * The reference of the key sealed in the credentials container; a refusal when it cannot be kept there.
     */
    private static function sealed(string $key, string $projectId, SecretStorage $secrets): string
    {
        $context = RecordReference::to(Project::class, $projectId)->toText();

        try {
            return $secrets->seal($key, $context);
        } catch (SecretKeyMissing|SecretServiceUnreachable $failure) {
            throw ProjectRefused::backupKeyMissing($failure);
        }
    }
}
