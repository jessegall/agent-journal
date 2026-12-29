<?php

declare(strict_types=1);

namespace Domain\Machines\Commands\RecordMachineTwice;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Options\Option;
use Domain\Machines\Commands\MachineCommand;
use Domain\Machines\Data\MachineTwiceData;
use Domain\Machines\Models\Machine;

/**
 * Records that a second program knocked with the key of a connected machine.
 *
 * @extends MachineCommand<bool>
 */
#[InternalCommand]
final readonly class RecordMachineTwiceCommand extends MachineCommand
{
    /**
     * @param  Option<string>  $machineId
     * @param  MachineTwiceData  $data
     */
    public function __construct(
        #[Target(Machine::class)]
        public Option $machineId,
        public MachineTwiceData $data,
    ) {}
}
