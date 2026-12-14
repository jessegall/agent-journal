<?php

declare(strict_types=1);

namespace Domain\Projects\Jobs;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Data\VolumeInspectionData;
use App\Engine\Docker\Exceptions\VolumeRefused;
use App\Engine\Settings\InstallationId;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\StorageOperation;
use Domain\Projects\Support\FolderCopier;
use Domain\Projects\Support\FolderSourceResolver;
use Illuminate\Container\Container;
use Override;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * Copies a project's files into a volume: makes the volume, copies every file of the source into it and compares both, so
 * the volume is used only once they are equal. The source is the operation's own folder when it is moved into a volume of
 * its own, or the storage the operation copies from; it is never changed or deleted.
 */
class CopyFilesIntoVolume extends StorageJob
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->makeVolume(...),
            $this->copyFiles(...),
            $this->compareFiles(...),
        ];
    }

    /**
     * Asks Docker for the volume; a retry gets the one made before.
     *
     * @param  Project  $project
     * @param  StorageOperation  $operation
     * @return Option<VolumeInspectionData>
     */
    protected function makeVolume(Project $project, StorageOperation $operation): Option
    {
        $reservation = $project->getStorage($operation->storage_id)->reservation(self::installationId());

        $reservation->assertMade(self::docker()->ensureVolume($reservation));

        return None::create();
    }

    /**
     * Copies the folder into the volume; a copy that stopped halfway is copied again over it.
     *
     * @param  Project  $project
     * @param  StorageOperation  $operation
     * @return Option<VolumeInspectionData>
     */
    protected function copyFiles(Project $project, StorageOperation $operation): Option
    {
        $volume = self::volumeOf($project, $operation);

        if (! self::copier()->copy(self::sourceOf($project, $operation), $volume)) {
            throw ProjectRefused::copyFailed();
        }

        return None::create();
    }

    /**
     * Compares the volume with the folder and gives the volume's facts once they hold the same files.
     *
     * @param  Project  $project
     * @param  StorageOperation  $operation
     * @return Option<VolumeInspectionData>
     */
    protected function compareFiles(Project $project, StorageOperation $operation): Option
    {
        $volume = self::volumeOf($project, $operation);

        if (! self::copier()->isEqual(self::sourceOf($project, $operation), $volume)) {
            throw ProjectRefused::copyDiffers();
        }

        return self::inspectionOf($volume);
    }

    /**
     * The facts Docker gives of the volume the work made.
     *
     * @param  string  $volume
     * @return Option<VolumeInspectionData>
     */
    protected static function inspectionOf(string $volume): Option
    {
        $inspection = self::docker()->inspectVolume($volume)->getOrThrow(VolumeRefused::gone($volume));

        return new Some(VolumeInspectionData::from($inspection));
    }

    /**
     * The name of the volume the operation copies the files into.
     */
    protected static function volumeOf(Project $project, StorageOperation $operation): string
    {
        return $project->getStorage($operation->storage_id)->volumeName(self::installationId());
    }

    /**
     * Where the agents' Docker finds the files the operation copies: the storage it copies from, else its own folder.
     */
    private static function sourceOf(Project $project, StorageOperation $operation): string
    {
        $sourceId = $operation->source_id->getOrElse($operation->storage_id);

        return self::folderSources()->sourceOf($project->getStorage($sourceId));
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
     * The id of this installation.
     */
    protected static function installationId(): string
    {
        return Container::getInstance()->make(InstallationId::class)->value();
    }
}
