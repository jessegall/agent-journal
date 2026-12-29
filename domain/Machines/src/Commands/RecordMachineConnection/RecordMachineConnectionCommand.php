<?php

declare(strict_types=1);

namespace Domain\Machines\Commands\RecordMachineConnection;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Options\Option;
use Domain\Machines\Commands\MachineCommand;
use Domain\Machines\Data\MachineConnectionData;
use Domain\Machines\Models\Machine;

/**
 * Records that a machine that runs processes has its connection.
 *
 * @extends MachineCommand<bool>
 */
#[InternalCommand]
final readonly class RecordMachineConnectionCommand extends MachineCommand
{
    /**
     * @param  Option<string>  $machineId
     * @param  MachineConnectionData  $data
     */
    public function __construct(
        #[Target(Machine::class)]
        public Option $machineId,
        public MachineConnectionData $data,
    ) {}
}
