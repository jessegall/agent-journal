<?php

declare(strict_types=1);

namespace App\Engine\Docker\Contracts;

use App\Engine\Docker;
use App\Engine\Docker\Dto\DiskSpace;
use App\Engine\Docker\Dto\MountSource;
use App\Engine\Docker\Exceptions\DiskUnreachable;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Container\Attributes\Scoped;

/**
 * Measures the disk a folder or a volume lies on, from the Docker that runs the agents.
 */
#[Scoped]
#[Bind(Docker\DiskSpaceReader::class)]
interface DiskSpaceReader
{
    /**
     * The space of the disk under the folder or the volume of that name.
     *
     * @param  MountSource  $source
     * @return DiskSpace
     *
     * @throws DiskUnreachable when the agents' Docker does not reach it
     */
    public function read(MountSource $source): DiskSpace;
}
