<?php

declare(strict_types=1);

namespace Domain\Projects\Jobs;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Data\VolumeInspectionData;
use App\Engine\Docker\Dto\MountSource;
use App\Engine\Docker\Exceptions\VolumeRefused;
use App\Engine\Settings\InstallationId;
use Domain\Projects\Data\StorageStepResultData;
use Domain\Projects\Dto\Installation;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\StorageOperation;
use Domain\Projects\Support\FolderCopier;
use Domain\Projects\Support\FolderSourceResolver;
use Override;

/**
 * Copies a project's files into a volume: makes the volume, copies every file of the source into it and compares both, so
 * the volume is used only once they are equal. The source is never changed or deleted.
 */
class CopyFilesIntoVolume extends StorageJob
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [$this->makeVolume(...), $this->copyFiles(...), $this->compareFiles(...)];
    }

    /**
     * Requests the volume from Docker; a retry gets the one made before.
     */
    protected function makeVolume(
        Project $project,
        StorageOperation $operation,
        DockerService $docker,
        InstallationId $installationId,
    ): StorageStepResultData {
        $reservation = $project->getStorage($operation->storage_id)->reservation(Installation::of($installationId));

        $reservation->assertMade($docker->ensureVolume($reservation));

        return StorageStepResultData::nothing();
    }

    /**
     * Copies the folder into the volume; a copy that stopped halfway is copied again over it.
     */
    protected function copyFiles(
        Project $project,
        StorageOperation $operation,
        FolderCopier $copier,
        FolderSourceResolver $folders,
        InstallationId $installationId,
    ): StorageStepResultData {
        $volume = self::volumeOf($project, $operation, $installationId);

        if (! $copier->copy(self::sourceOf($project, $operation, $folders), $volume)) {
            throw ProjectRefused::copyFailed();
        }

        return StorageStepResultData::nothing();
    }

    /**
     * Compares the volume with the folder and gives the volume's facts once they hold the same files.
     */
    protected function compareFiles(
        Project $project,
        StorageOperation $operation,
        FolderCopier $copier,
        FolderSourceResolver $folders,
        InstallationId $installationId,
        DockerService $docker,
    ): StorageStepResultData {
        $volume = self::volumeOf($project, $operation, $installationId);

        if (! $copier->isEqual(self::sourceOf($project, $operation, $folders), $volume)) {
            throw ProjectRefused::copyDiffers();
        }

        return self::inspectionOf($volume, $docker);
    }

    /**
     * The facts Docker gives of the volume the work made.
     */
    protected static function inspectionOf(string $volume, DockerService $docker): StorageStepResultData
    {
        $inspection = $docker->inspectVolume($volume)->getOrThrow(VolumeRefused::gone($volume));

        return StorageStepResultData::ofVolume(VolumeInspectionData::from($inspection));
    }

    /**
     * The name of the volume the operation copies the files into.
     */
    protected static function volumeOf(
        Project $project,
        StorageOperation $operation,
        InstallationId $installationId,
    ): string {
        return $project->getStorage($operation->storage_id)->volumeName(Installation::of($installationId));
    }

    /**
     * Where the agents' Docker finds the files the operation copies.
     */
    private static function sourceOf(
        Project $project,
        StorageOperation $operation,
        FolderSourceResolver $folders,
    ): MountSource {
        $sourceId = $operation->source_id->getOrThrow(ProjectRefused::sourceUnreachable());

        return $folders->sourceOf($project->getStorage($sourceId)->asResource());
    }
}
