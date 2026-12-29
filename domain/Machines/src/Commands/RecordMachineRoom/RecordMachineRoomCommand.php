<?php

declare(strict_types=1);

namespace Domain\Machines\Commands\RecordMachineRoom;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Options\Option;
use Domain\Machines\Commands\MachineCommand;
use Domain\Machines\Data\MachineRoomReportData;
use Domain\Machines\Models\Machine;

/**
 * Records the room a machine that runs processes told of.
 *
 * @extends MachineCommand<bool>
 */
#[InternalCommand]
final readonly class RecordMachineRoomCommand extends MachineCommand
{
    /**
     * @param  Option<string>  $machineId
     * @param  MachineRoomReportData  $data
     */
    public function __construct(
        #[Target(Machine::class)]
        public Option $machineId,
        public MachineRoomReportData $data,
    ) {}
}
