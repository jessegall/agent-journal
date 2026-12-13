<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\DiskSpaceReader;
use App\Engine\Docker\Dtos\VolumeInspection;
use App\Engine\Docker\Exceptions\DiskUnreachable;
use App\Engine\Settings\InstallationId;
use Domain\Projects\Data\StorageInspectionData;
use Domain\Projects\Enums\ProjectStorageStatus;
use Domain\Projects\Enums\StorageType;
use Domain\Projects\Models\ProjectStorage;
use Illuminate\Container\Attributes\Config;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * Looks at a storage through the agents' Docker and says how it stands; it changes and deletes nothing.
 */
final readonly class StorageInspector
{
    public function __construct(
        private DockerService $docker,
        private DiskSpaceReader $disks,
        private InstallationId $installation,
        #[Config('journal.projects.host_folder')]
        private string|null $sharedFolder = null,
    ) {}

    /**
     * How the storage stands now, with the space on its disk.
     */
    public function inspect(ProjectStorage $storage): StorageInspectionData
    {
        return match ($storage->type) {
            StorageType::Folder => $this->inspectFolder($storage),
            StorageType::Volume => $this->inspectVolume($storage),
        };
    }

    /**
     * A folder the agents' Docker reaches is ready. One it does not reach is gone when it lies in the shared projects folder, and
     * not checked anywhere else.
     */
    private function inspectFolder(ProjectStorage $storage): StorageInspectionData
    {
        try {
            $space = $this->disks->read($storage->location);
        } catch (DiskUnreachable) {
            return StorageInspectionData::of($storage, $this->unreachedStatusOf($storage), None::create());
        }

        return StorageInspectionData::of($storage, ProjectStorageStatus::Ready, new Some($space));
    }

    /**
     * How a folder the agents' Docker does not reach stands: gone in the shared projects folder, not checked elsewhere.
     */
    private function unreachedStatusOf(ProjectStorage $storage): ProjectStorageStatus
    {
        $isShared = Option::fromValue($this->sharedFolder)->filter(static fn (string $folder): bool => str_starts_with($storage->location, "{$folder}/"))->isDefined();

        if ($isShared) {
            return ProjectStorageStatus::Missing;
        }

        return ProjectStorageStatus::NotChecked;
    }

    /**
     * A volume is ready when its name and labels are the ones it was made with. Its disk is only measured then, as Docker makes
     * an empty volume for a name it does not know.
     */
    private function inspectVolume(ProjectStorage $storage): StorageInspectionData
    {
        $volumes = $this->docker->volumes($this->installation->value());
        $found = array_find($volumes, static fn (VolumeInspection $volume): bool => $volume->name === $storage->location);

        if ($found === null) {
            return StorageInspectionData::of($storage, ProjectStorageStatus::Missing, None::create());
        }

        if (! $storage->isHeldBy($found)) {
            return StorageInspectionData::of($storage, ProjectStorageStatus::Changed, None::create());
        }

        try {
            $space = $this->disks->read($storage->location);
        } catch (DiskUnreachable) {
            return StorageInspectionData::of($storage, ProjectStorageStatus::Ready, None::create());
        }

        return StorageInspectionData::of($storage, ProjectStorageStatus::Ready, new Some($space));
    }
}
