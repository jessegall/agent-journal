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
use Illuminate\Container\Container;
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
        return [
            $this->restoreBackup(...),
        ];
    }

    /**
     * Unpacks the backup into the volume, and gives the volume once every file came back.
     */
    private function restoreBackup(Project $project, StorageOperation $operation): StorageStepResultData
    {
        $backup = $project->firstBackupsRestoredBy($operation->id)->getOrThrow(ProjectRefused::backupUnsaved());
        $installation = Installation::of(self::container(InstallationId::class));
        $reservation = $project->getStorage($operation->storage_id)->reservation($installation);
        $volume = self::container(DockerService::class)->ensureVolume($reservation);
        $key = self::keyOf($project, $backup);

        $report = self::container(ProjectBackupRunner::class)->restore($volume->name, $backup->asResource(), $key);

        $report->assertUnpacked();

        return StorageStepResultData::ofVolume(VolumeInspectionData::fromVolumeInspection($volume));
    }

    /**
     * The key that opens the backup; a refusal when it cannot be read.
     */
    private static function keyOf(Project $project, ProjectBackup $backup): string
    {
        $reference = $backup->key_reference->getOrThrow(ProjectRefused::backupUnsaved());

        try {
            return self::container(SecretStorage::class)->open($reference, RecordReference::of($project)->toText());
        } catch (SecretServiceUnreachable|SecretUnreadable $failure) {
            throw ProjectRefused::restoreKeyMissing($failure);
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
