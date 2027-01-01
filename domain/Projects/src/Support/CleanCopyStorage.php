<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Data\VolumeInspectionData;
use App\Engine\Docker\DockerUsageReader;
use App\Engine\Docker\Dto\VolumeInspection;
use App\Engine\Docker\Dto\VolumeRemoval;
use App\Engine\Docker\UnchangedVolumeRemover;
use App\Engine\Settings\Contracts\InstallationId;
use App\Engine\Storage\Contracts\ClearableStorageSource;
use App\Engine\Storage\Dto\StorageShare;
use App\Engine\Storage\Enums\StorageKind;
use Domain\Projects\Enums\StoragePurpose;
use Override;

/**
 * The volumes with the clean copies of projects, which the next copy makes again.
 */
final readonly class CleanCopyStorage implements ClearableStorageSource
{
    public function __construct(
        private DockerService $docker,
        private InstallationId $installation,
        private DockerUsageReader $usage,
        private UnchangedVolumeRemover $remover,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function storageShares(): array
    {
        $names = array_column($this->volumes(), 'name');
        $bytes = $this->usage->read()->bytesOfVolumes($names);

        return [StorageShare::measuredNow(StorageKind::CleanCopies, $bytes)];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function clearedKind(): StorageKind
    {
        return StorageKind::CleanCopies;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function clearOldest(int $bytes): int
    {
        $usage = $this->usage->read();
        $volumes = $this->volumes();
        $freed = 0;

        usort($volumes, static fn (VolumeInspection $one, VolumeInspection $other): int
            => $one->createdAt <=> $other->createdAt);

        foreach ($volumes as $volume) {
            if ($freed >= $bytes) {
                break;
            }

            // Docker refuses one a copy is being made from, which is tried again later.
            if (rescue(fn (): bool => $this->remove($volume), false)) {
                $freed += $usage->bytesOfVolumes([$volume->name]);
            }
        }

        return $freed;
    }

    /**
     * Removes the volume while it is unchanged.
     */
    private function remove(VolumeInspection $volume): bool
    {
        return $this->remover->remove(new VolumeRemoval(VolumeInspectionData::fromVolumeInspection($volume)));
    }

    /**
     * The volumes of the installation that hold clean copies.
     *
     * @return list<VolumeInspection>
     */
    private function volumes(): array
    {
        $volumes = $this->docker->volumes($this->installation->value());

        return array_values(array_filter(
            $volumes,
            static fn (VolumeInspection $volume): bool => $volume->hasPurpose(StoragePurpose::CleanCopies->value),
        ));
    }
}
