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
use Illuminate\Container\Container;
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
    protected function makeVolume(Project $project, StorageOperation $operation): StorageStepResultData
    {
        $reservation = $project->getStorage($operation->storage_id)->reservation(self::installation());

        $reservation->assertMade(self::docker()->ensureVolume($reservation));

        return StorageStepResultData::nothing();
    }

    /**
     * Copies the folder into the volume; a copy that stopped halfway is copied again over it.
     */
    protected function copyFiles(Project $project, StorageOperation $operation): StorageStepResultData
    {
        $volume = self::volumeOf($project, $operation);

        if (! self::copier()->copy(self::sourceOf($project, $operation), $volume)) {
            throw ProjectRefused::copyFailed();
        }

        return StorageStepResultData::nothing();
    }

    /**
     * Compares the volume with the folder and gives the volume's facts once they hold the same files.
     */
    protected function compareFiles(Project $project, StorageOperation $operation): StorageStepResultData
    {
        $volume = self::volumeOf($project, $operation);

        if (! self::copier()->isEqual(self::sourceOf($project, $operation), $volume)) {
            throw ProjectRefused::copyDiffers();
        }

        return self::inspectionOf($volume);
    }

    /**
     * The facts Docker gives of the volume the work made.
     */
    protected static function inspectionOf(string $volume): StorageStepResultData
    {
        $inspection = self::docker()->inspectVolume($volume)->getOrThrow(VolumeRefused::gone($volume));

        return StorageStepResultData::ofVolume(VolumeInspectionData::from($inspection));
    }

    /**
     * The name of the volume the operation copies the files into.
     */
    protected static function volumeOf(Project $project, StorageOperation $operation): string
    {
        return $project->getStorage($operation->storage_id)->volumeName(self::installation());
    }

    /**
     * Where the agents' Docker finds the files the operation copies.
     */
    private static function sourceOf(Project $project, StorageOperation $operation): MountSource
    {
        $sourceId = $operation->source_id->getOrThrow(ProjectRefused::sourceUnreachable());

        return self::folderSources()->sourceOf($project->getStorage($sourceId)->asResource());
    }

    /**
     * The Docker that runs the agents.
     */
    protected static function docker(): DockerService
    {
        return Container::getInstance()->make(DockerService::class);
    }

    /**
     * The class that copies and compares a folder and a volume.
     */
    private static function copier(): FolderCopier
    {
        return Container::getInstance()->make(FolderCopier::class);
    }

    /**
     * The class that gives where the agents' Docker finds a storage.
     */
    protected static function folderSources(): FolderSourceResolver
    {
        return Container::getInstance()->make(FolderSourceResolver::class);
    }

    /**
     * This installation.
     */
    protected static function installation(): Installation
    {
        return Installation::of(Container::getInstance()->make(InstallationId::class));
    }
}
