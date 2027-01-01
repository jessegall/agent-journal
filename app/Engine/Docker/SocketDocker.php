<?php

declare(strict_types=1);

namespace App\Engine\Docker;

use App\Engine\Docker\Contracts\CleanableDocker;
use Override;

/**
 * A Docker reached through a socket of its own.
 */
final readonly class SocketDocker implements CleanableDocker
{
    public function __construct(private DockerClient $client) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function images(): array
    {
        return $this->client->listImages();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function containers(): array
    {
        return $this->client->listContainers();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function removeImageTag(string $tag): void
    {
        $this->client->removeImageTag($tag);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function pruneBuildCache(int $keepBytes): int
    {
        return $this->client->pruneBuildCache($keepBytes);
    }
}
