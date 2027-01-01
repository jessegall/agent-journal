<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\DockerUsageReader;
use App\Engine\Docker\Dto\VolumeInspection;
use App\Engine\Options\Some;
use App\Engine\Settings\Contracts\InstallationId;
use App\Engine\Storage\Contracts\ClearableStorageSource;
use App\Engine\Storage\Dto\StorageShare;
use App\Engine\Storage\Enums\StorageKind;
use Carbon\CarbonImmutable;
use Domain\Projects\Enums\StoragePurpose;
use Override;

/**
 * The volumes of the installation, but for the clean copies and the agents' own copies, which are kinds of their own.
 */
final readonly class ProjectVolumeStorage implements ClearableStorageSource
{
    /**
     * How long, in days, a volume was seen unused before it goes because room is needed.
     */
    private const int SEEN_UNUSED_DAYS = 1;

    public function __construct(
        private DockerService $docker,
        private InstallationId $installation,
        private DockerUsageReader $usage,
        private RemakeableVolumeRemover $remover,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function storageShares(): array
    {
        $volumes = array_filter($this->docker->volumes($this->installation->value()), self::isOfThisKind(...));

        $bytes = $this->usage->read()->bytesOfVolumes(array_column($volumes, 'name'));

        $href = new Some(route('projects.unused-files', absolute: false));

        return [new StorageShare(StorageKind::Volumes, $bytes, CarbonImmutable::now(), $href)];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function clearedKind(): StorageKind
    {
        return StorageKind::Volumes;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function clearOldest(int $bytes): int
    {
        $seenBefore = CarbonImmutable::now()->subDays(self::SEEN_UNUSED_DAYS);

        return $this->remover->removeSeenBefore($seenBefore, $bytes, $this->usage->read()->volumeBytes);
    }

    /**
     * Whether the volume is neither a clean copy nor a worktree.
     */
    private static function isOfThisKind(VolumeInspection $volume): bool
    {
        return ! $volume->hasPurpose(StoragePurpose::CleanCopies->value)
            && ! $volume->hasPurpose(StoragePurpose::Worktree->value);
    }
}
