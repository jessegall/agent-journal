<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Docker\Dto\ImageListing;
use App\Engine\Docker\DockerUsageReader;
use App\Engine\Storage\Contracts\ClearableStorageSource;
use App\Engine\Storage\Enums\StorageKind;
use Override;

/**
 * The earlier builds of the agent images, which are kept to go back to. Their size is measured with the images.
 */
final readonly class PreviousImageStorage implements ClearableStorageSource
{
    public function __construct(private DockerUsageReader $usage, private ReplacedImageCleaner $replaced) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function storageShares(): array
    {
        return [];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function clearedKind(): StorageKind
    {
        return StorageKind::PreviousVersions;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function clearOldest(int $bytes): int
    {
        $sizes = [];

        foreach ($this->usage->read()->images as $image) {
            $sizes[$image->id] = $image->ownBytes();
        }

        return $this->replaced->removeEarlier($bytes, $sizes);
    }
}
