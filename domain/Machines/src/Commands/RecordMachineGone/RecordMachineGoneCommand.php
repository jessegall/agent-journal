<?php

declare(strict_types=1);

namespace Domain\Machines\Commands\RecordMachineGone;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Machines\Commands\MachineCommand;
use Domain\Machines\Models\Machine;

/**
 * Records that a machine has been without its connection for a minute.
 *
 * @extends MachineCommand<bool>
 */
#[InternalCommand]
final readonly class RecordMachineGoneCommand extends MachineCommand
{
    /**
     * @param  int  $at
     * @param  Option<string>  $machineId
     */
    public function __construct(
        public int $at,
        #[Target(Machine::class)]
        public Option $machineId = new None(),
    ) {}
}
