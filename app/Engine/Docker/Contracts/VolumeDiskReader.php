<?php

declare(strict_types=1);

namespace App\Engine\Docker\Contracts;

use App\Engine\Docker;
use App\Engine\Docker\Dto\DiskSpace;
use App\Engine\Docker\Exceptions\DiskUnreachable;
use App\Engine\Options\Option;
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

    /**
     * The space measured last, without asking Docker; none before the first measurement, which then follows the answer.
     *
     * @return Option<DiskSpace>
     */
    public function lastSpace(): Option;
}
