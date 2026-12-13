<?php

declare(strict_types=1);

namespace Domain\Projects\Enums;

use Domain\Projects\Jobs\PrepareProjectCheckout;
use Domain\Projects\Jobs\PrepareProjectVolume;
use Domain\Projects\Jobs\StorageJob;
use Domain\Projects\Jobs\UnlinkProjectFolder;

/**
 * What a piece of work on storage does.
 */
enum StorageOperationType: string
{
    case PrepareVolume = 'prepare-volume';
    case PrepareCheckout = 'prepare-checkout';
    case Unlink = 'unlink';

    /**
     * The job that does the work of the operation.
     */
    public function jobFor(string $projectId, string $operationId): StorageJob
    {
        return match ($this) {
            self::PrepareVolume => new PrepareProjectVolume($projectId, $operationId),
            self::PrepareCheckout => new PrepareProjectCheckout($projectId, $operationId),
            self::Unlink => new UnlinkProjectFolder($projectId, $operationId),
        };
    }

    /**
     * Whether the storage goes once the work is done.
     */
    public function removesStorage(): bool
    {
        return $this === self::Unlink;
    }
}
