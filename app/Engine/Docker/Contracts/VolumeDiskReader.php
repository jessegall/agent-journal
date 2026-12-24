<?php

declare(strict_types=1);

namespace App\Engine\Docker\Contracts;

use App\Engine\Docker;
use App\Engine\Docker\Dto\DiskSpace;
use App\Engine\Docker\Exceptions\DiskUnreachable;
use Illuminate\Container\Attributes\Bind;

/**
 * Measures the disk the agents' Docker keeps its volumes on.
 */
#[Bind(Docker\VolumeDiskReader::class)]
interface VolumeDiskReader
{
    /**
     * The space of that disk.
     *
     * @return DiskSpace
     *
     * @throws DiskUnreachable when the agents' Docker does not answer
     */
    public function space(): DiskSpace;
}
