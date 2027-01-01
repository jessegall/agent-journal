<?php

declare(strict_types=1);

namespace App\Engine\Docker\Dto;

use App\Engine\Data\JournalDto;

/**
 * What a Docker keeps on its disk, as it counts it itself.
 */
final class DockerUsage extends JournalDto
{
    /**
     * @param  int  $layersBytes  what all images take together
     * @param  list<ImageListing>  $images
     * @param  int  $buildCacheBytes  without what an image holds too
     * @param  array<string, int>  $volumeBytes  the bytes by the name of each volume it could measure
     * @param  int  $clearableBuildCacheBytes
     * @param  list<string>  $unusedVolumes
     */
    public function __construct(
        public readonly int $layersBytes,
        public readonly array $images,
        public readonly int $buildCacheBytes,
        public readonly array $volumeBytes,
        public readonly int $clearableBuildCacheBytes,
        public readonly array $unusedVolumes,
    ) {}

    /**
     * The bytes the volumes of these names take together; one it could not measure counts for nothing.
     *
     * @param  list<string>  $names
     * @return int
     */
    public function bytesOfVolumes(array $names): int
    {
        return array_sum(array_intersect_key($this->volumeBytes, array_flip($names)));
    }
}
