<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Docker\Contracts\DiskSpaceReader;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dto\MountSource;
use App\Engine\Docker\Dto\VolumeInspection;
use App\Engine\Docker\Enums\VolumeLabel;
use App\Engine\Docker\Exceptions\DiskUnreachable;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Settings\Contracts\InstallationId;
use Domain\Projects\Data\StorageInspectionData;
use Domain\Projects\Enums\ProjectStorageStatus;
use Domain\Projects\Enums\StorageType;
use Domain\Projects\Resources\ProjectStorageResource;

/**
 * Looks at a storage through the agents' Docker and says how it stands; it changes and deletes nothing.
 */
final readonly class StorageInspector
{
    public function __construct(
        private DockerService $docker,
        private DiskSpaceReader $disks,
        private InstallationId $installation,
        private SharedProjectsFolder $sharedFolder,
        private FolderSourceResolver $folderSources,
    ) {}

    /**
     * How the storage stands now, with the space on its disk.
     */
    public function inspect(ProjectStorageResource $storage): StorageInspectionData
    {
        return match ($storage->type) {
            StorageType::Folder => $this->inspectFolder($storage),
            StorageType::Volume => $this->inspectVolume($storage),
        };
    }

    /**
     * A folder the agents' Docker reaches is ready. One it does not reach is gone when it lies in the shared projects folder, and
     * not checked anywhere else; one that waits for the server's access keeps waiting.
     */
    private function inspectFolder(ProjectStorageResource $storage): StorageInspectionData
    {
        if ($storage->awaitsAccess) {
            return StorageInspectionData::of($storage, ProjectStorageStatus::WaitingForAccess, None::create());
        }

        try {
            $space = $this->disks->read($this->folderSources->sourceOf($storage));
        } catch (DiskUnreachable) {
            return StorageInspectionData::of($storage, $this->unreachedStatusOf($storage), None::create());
        }

        return StorageInspectionData::of($storage, ProjectStorageStatus::Ready, new Some($space));
    }

    /**
     * How a folder the agents' Docker does not reach stands: gone in the shared projects folder, not checked elsewhere.
     */
    private function unreachedStatusOf(ProjectStorageResource $storage): ProjectStorageStatus
    {
        if ($this->sharedFolder->contains($storage->location)) {
            return ProjectStorageStatus::Missing;
        }

        return ProjectStorageStatus::NotChecked;
    }

    /**
     * A volume is ready when its name and labels are the ones it was made with. Its disk is only measured then, as Docker makes
     * an empty volume for a name it does not know.
     */
    private function inspectVolume(ProjectStorageResource $storage): StorageInspectionData
    {
        $volumes = $this->docker->volumes($this->installation->value());

        $found = array_find(
            $volumes,
            static fn (VolumeInspection $volume): bool => $volume->name === $storage->location,
        );

        if ($found === null) {
            return StorageInspectionData::of($storage, ProjectStorageStatus::Missing, None::create());
        }

        $labels = [
            VolumeLabel::Storage->value => $storage->id,
            VolumeLabel::Generation->value => $storage->generation,
        ];

        if (! $found->hasLabels($labels)) {
            return StorageInspectionData::of($storage, ProjectStorageStatus::Changed, None::create());
        }

        try {
            $space = $this->disks->read(MountSource::of($storage->location));
        } catch (DiskUnreachable) {
            return StorageInspectionData::of($storage, ProjectStorageStatus::Ready, None::create());
        }

        return StorageInspectionData::of($storage, ProjectStorageStatus::Ready, new Some($space));
    }
}
