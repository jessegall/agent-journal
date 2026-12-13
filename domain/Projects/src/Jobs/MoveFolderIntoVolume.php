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
 * Moves a project's folder into a volume of its own: makes the volume, copies every file into it and compares both, so the
 * storage points at the volume only once they are equal. The folder itself is never changed or deleted.
 */
final class MoveFolderIntoVolume extends StorageJob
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
     * @return Option<VolumeInspectionData>
     */
    private function makeVolume(Project $project, StorageOperation $operation): Option
    {
        $reservation = $project->getStorage($operation->storage_id)->reservation(self::installationId());

        $reservation->assertMade(self::docker()->ensureVolume($reservation));

        return None::create();
    }

    /**
     * Copies the folder into the volume; a copy that stopped halfway is copied again over it.
     *
     * @return Option<VolumeInspectionData>
     */
    private function copyFiles(Project $project, StorageOperation $operation): Option
    {
        $storage = $project->getStorage($operation->storage_id);
        $volume = $storage->reservation(self::installationId())->name();

        if (! self::copier()->copy(self::folderSources()->sourceOf($storage), $volume)) {
            throw ProjectRefused::copyFailed();
        }

        return None::create();
    }

    /**
     * Compares the volume with the folder and gives the volume's facts once they hold the same files.
     *
     * @return Option<VolumeInspectionData>
     */
    private function compareFiles(Project $project, StorageOperation $operation): Option
    {
        $storage = $project->getStorage($operation->storage_id);
        $volume = $storage->reservation(self::installationId())->name();

        if (! self::copier()->isEqual(self::folderSources()->sourceOf($storage), $volume)) {
            throw ProjectRefused::copyDiffers();
        }

        $inspection = self::docker()->inspectVolume($volume)->getOrThrow(VolumeRefused::gone($volume));

        return new Some(VolumeInspectionData::from($inspection));
    }

    /**
     * The Docker that runs the agents.
     */
    private static function docker(): DockerService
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
    private static function folderSources(): FolderSourceResolver
    {
        return Container::getInstance()->make(FolderSourceResolver::class);
    }

    /**
     * The id of this installation.
     */
    private static function installationId(): string
    {
        return Container::getInstance()->make(InstallationId::class)->value();
    }
}
