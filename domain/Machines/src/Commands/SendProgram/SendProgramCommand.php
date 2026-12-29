<?php

declare(strict_types=1);

namespace Domain\Machines\Commands\SendProgram;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\Machines\Commands\MachineCommand;
use Domain\Machines\Models\Machine;

/**
 * Sends a connected machine the program of this journal when it runs an older one.
 *
 * @extends MachineCommand<null>
 */
#[InternalCommand]
final readonly class SendProgramCommand extends MachineCommand
{
    public function __construct(
        #[Target(Machine::class)]
        public string $machineId,
    ) {}
}
