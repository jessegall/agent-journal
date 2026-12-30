<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use Domain\Machines\Contracts\MachineContract;
use Domain\Machines\Enums\MachineStatus;
use Domain\Terminals\Exceptions\MachineStartRefused;

/**
 * Whether a machine can take another agent of a user.
 */
final readonly class MachineStartCheck
{
    /**
     * Requires an uncontested lease and a free place on a machine of the user.
     */
    public function assertMayStart(MachineContract $machine, string $ownerId): void
    {
        if ($machine->actorId !== $ownerId) {
            throw MachineStartRefused::unknown();
        }

        if ($machine->status->isNot(MachineStatus::Online)) {
            throw MachineStartRefused::unavailable();
        }

        if (! $machine->room()->hasRoom()) {
            throw MachineStartRefused::withoutRoom($machine->name->get(), $machine->room());
        }
    }
}
