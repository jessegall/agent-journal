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
        $usage = $this->usage->read();

        $share = StorageShare::measuredNow(
            StorageKind::BuildCache,
            $usage->buildCacheBytes,
            $usage->clearableBuildCacheBytes,
        );

        return [$share];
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
        $usage = $this->usage->read();

        if ($usage->clearableBuildCacheBytes === 0) {
            return 0;
        }

        $keep = $usage->buildCacheBytes - min($bytes, $usage->clearableBuildCacheBytes);

        return $this->docker->pruneBuildCache($keep);
    }
}
