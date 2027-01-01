<?php

declare(strict_types=1);

namespace App\Engine\Docker\Contracts;

use App\Engine\Docker\Dto\ContainerSummary;
use App\Engine\Docker\Dto\ImageListing;

/**
 * A Docker whose unused images and build cache the journal can clear.
 */
interface CleanableDocker
{
    /**
     * Every image Docker holds, without the layers a later one is built on.
     *
     * @return list<ImageListing>
     */
    public function images(): array;

    /**
     * Every container the daemon holds, running or not.
     *
     * @return list<ContainerSummary>
     */
    public function containers(): array;

    /**
     * Removes one tag, digest name or id of an image without force; one that is gone counts as removed.
     */
    public function removeImageTag(string $tag): void;

    /**
     * Removes the build cache above the limit, the least recently used first, and gives the bytes that came back.
     */
    public function pruneBuildCache(int $keepBytes): int;
}
