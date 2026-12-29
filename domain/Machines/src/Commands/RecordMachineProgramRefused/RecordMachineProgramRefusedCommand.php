<?php

declare(strict_types=1);

namespace Domain\Machines\Commands\RecordMachineProgramRefused;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\Machines\Commands\MachineCommand;
use Domain\Machines\Models\Machine;

/**
 * Records why the program of a machine did not take a newer one.
 *
 * @extends MachineCommand<null>
 */
#[InternalCommand]
final readonly class RecordMachineProgramRefusedCommand extends MachineCommand
{
    public function __construct(
        #[Target(Machine::class)]
        public string $machineId,
        public string $reason,
    ) {}
}
