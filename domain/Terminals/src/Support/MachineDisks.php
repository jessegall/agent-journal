<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Docker\Dto\DiskSpace;
use App\Engine\Storage\Contracts\DiskSource;
use App\Engine\Storage\Dto\Disk;
use Domain\Machines\Contracts\MachineContract;
use Domain\Machines\Contracts\MachinesApi;
use Override;

/**
 * The disks of the machines of the users, as their terminals report them.
 */
final readonly class MachineDisks implements DiskSource
{
    public function __construct(
        private MachineDiskCache $cache,
        private MachinesApi $machines,
        private ActorNameReader $names,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function disks(): array
    {
        $spaces = $this->cache->all();

        return array_map($this->diskOf(...), array_keys($spaces), array_values($spaces));
    }

    /**
     * The disk under the name of its machine, or of the user when the machine has none.
     */
    private function diskOf(string $machineId, DiskSpace $space): Disk
    {
        $name = $this->machines->findById($machineId)
            ->flatMap(static fn (MachineContract $machine) => $machine->name)
            ->getOrElse($this->names->nameOrGone($machineId));

        return new Disk($machineId, $name, $space->totalBytes, $space->freeBytes);
    }
}
