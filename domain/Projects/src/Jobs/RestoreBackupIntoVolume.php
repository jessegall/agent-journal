<?php

declare(strict_types=1);

namespace Domain\Projects\Jobs;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Data\VolumeInspectionData;
use App\Engine\Records\RecordReference;
use App\Engine\Secrets\Contracts\SecretStorage;
use App\Engine\Secrets\Exceptions\SecretServiceUnreachable;
use App\Engine\Secrets\Exceptions\SecretUnreadable;
use App\Engine\Settings\InstallationId;
use Domain\Projects\Data\StorageStepResultData;
use Domain\Projects\Dto\Installation;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectBackup;
use Domain\Projects\Models\StorageOperation;
use Domain\Projects\Support\ProjectBackupRunner;
use Override;

/**
 * Restores a backup into the new volume of its operation, beside the project's current files, which it never touches.
 */
final class RestoreBackupIntoVolume extends StorageJob
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [$this->restoreBackup(...)];
    }

    /**
     * Unpacks the backup into the volume, and gives the volume once every file came back.
     */
    private function restoreBackup(
        Project $project,
        StorageOperation $operation,
        InstallationId $installationId,
        DockerService $docker,
        ProjectBackupRunner $backups,
        SecretStorage $secrets,
    ): StorageStepResultData {
        $backup = $project->firstBackupsRestoredBy($operation->id)->getOrThrow(ProjectRefused::backupUnsaved());
        $installation = Installation::of($installationId);
        $reservation = $project->getStorage($operation->storage_id)->reservation($installation);
        $volume = $docker->ensureVolume($reservation);
        $key = self::keyOf($project, $backup, $secrets);

        $report = $backups->restore($volume->name, $backup->asResource(), $key);

        $report->assertUnpacked();

        return StorageStepResultData::ofVolume(VolumeInspectionData::fromVolumeInspection($volume));
    }

    /**
     * The key that opens the backup; a refusal when it cannot be read.
     */
    private static function keyOf(Project $project, ProjectBackup $backup, SecretStorage $secrets): string
    {
        $reference = $backup->key_reference->getOrThrow(ProjectRefused::backupUnsaved());

        try {
            return $secrets->open($reference, RecordReference::of($project)->toText());
        } catch (SecretServiceUnreachable|SecretUnreadable $failure) {
            throw ProjectRefused::restoreKeyMissing($failure);
        }
    }
}
