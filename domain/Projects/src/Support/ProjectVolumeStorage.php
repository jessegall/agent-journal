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

        $usage = $this->usage->read();
        $names = array_column($volumes, 'name');
        $bytes = $usage->bytesOfVolumes($names);
        $unused = array_intersect($names, $usage->unusedVolumes);
        $sizes = array_intersect_key($usage->volumeBytes, array_flip($unused));
        $seenBefore = CarbonImmutable::now()->subDays(self::SEEN_UNUSED_DAYS);
        $clearableBytes = $this->remover->clearableBytes($seenBefore, $sizes);

        $href = new Some(route('projects.unused-files', absolute: false));

        return [new StorageShare(StorageKind::Volumes, $bytes, CarbonImmutable::now(), $href, $clearableBytes)];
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

        $usage = $this->usage->read();
        $sizes = array_intersect_key($usage->volumeBytes, array_flip($usage->unusedVolumes));

        return $this->remover->removeSeenBefore($seenBefore, $bytes, $sizes);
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
