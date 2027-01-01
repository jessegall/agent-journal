<?php

declare(strict_types=1);

namespace App\Engine\Storage\Sources;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\DockerUsageReader;
use App\Engine\Storage\Contracts\ClearableStorageSource;
use App\Engine\Storage\Dto\StorageShare;
use App\Engine\Storage\Enums\StorageKind;
use Override;

/**
 * The build cache of the agents' Docker.
 */
final readonly class BuildCacheStorage implements ClearableStorageSource
{
    public function __construct(private DockerService $docker, private DockerUsageReader $usage) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function storageShares(): array
    {
        return [StorageShare::measuredNow(StorageKind::BuildCache, $this->usage->read()->buildCacheBytes)];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function clearedKind(): StorageKind
    {
        return StorageKind::BuildCache;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function clearOldest(int $bytes): int
    {
        $keep = max(0, $this->usage->read()->buildCacheBytes - $bytes);

        return $this->docker->pruneBuildCache($keep);
    }
}
