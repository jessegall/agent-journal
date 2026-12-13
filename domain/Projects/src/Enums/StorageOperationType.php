<?php

declare(strict_types=1);

namespace Domain\Projects\Enums;

use Domain\Projects\Jobs\PrepareProjectVolume;
use Domain\Projects\Jobs\StorageJob;

/**
 * What a piece of work on storage does.
 */
enum StorageOperationType: string
{
    case PrepareVolume = 'prepare-volume';

    /**
     * The job that does the work of the operation.
     */
    public function jobFor(string $projectId, string $operationId): StorageJob
    {
        return match ($this) {
            self::PrepareVolume => new PrepareProjectVolume($projectId, $operationId),
        };
    }
}
