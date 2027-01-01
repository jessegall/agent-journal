<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Docker\Dto\ImageListing;
use App\Engine\Docker\DockerUsageReader;
use App\Engine\Docker\UnusedImageCleaner;
use App\Engine\Storage\Contracts\ClearableStorageSource;
use App\Engine\Storage\Dto\StorageShare;
use App\Engine\Storage\Enums\StorageKind;
use Override;

/**
 * The images of the agents' Docker, but for the earlier versions, which are a kind of their own.
 */
final readonly class ImageStorage implements ClearableStorageSource
{
    public function __construct(
        private DockerUsageReader $usage,
        private ReplacedImageCleaner $replaced,
        private UnusedImageCleaner $unused,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function storageShares(): array
    {
        $usage = $this->usage->read();
        $digests = $this->replaced->earlierDigests();

        $earlier = array_filter(
            $usage->images,
            static fn (ImageListing $image): bool => in_array($image->id, $digests, true),
        );

        $earlierBytes = array_sum(array_map(static fn (ImageListing $image): int => $image->ownBytes(), $earlier));

        return [
            StorageShare::measuredNow(StorageKind::Images, max(0, $usage->layersBytes - $earlierBytes)),
            StorageShare::measuredNow(StorageKind::PreviousVersions, $earlierBytes),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function clearedKind(): StorageKind
    {
        return StorageKind::Images;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function clearOldest(int $bytes): int
    {
        return $this->unused->clearNow($bytes);
    }
}
