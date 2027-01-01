<?php

declare(strict_types=1);

namespace App\Engine\Storage\Contracts;

use App\Engine\Storage\Dto\Disk;

/**
 * Knows disks the journal writes on: list the class under the extensions of its domain.
 */
interface DiskSource
{
    /**
     * Each disk as it was measured last; reading it asks nobody.
     *
     * @return list<Disk>
     */
    public function disks(): array;
}
