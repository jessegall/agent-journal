<?php

declare(strict_types=1);

namespace App\Engine\Storage\Contracts;

use App\Engine\Storage\Dto\StorageShare;

/**
 * Takes room on the disk: list the class under the extensions of its domain.
 */
interface StorageSource
{
    /**
     * What it takes now. Only the hourly round asks, so it may ask Docker.
     *
     * @return list<StorageShare>
     */
    public function storageShares(): array;
}
