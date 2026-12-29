<?php

declare(strict_types=1);

namespace Domain\Machines\Commands\RecordMachineReport;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\Machines\Commands\MachineCommand;
use Domain\Machines\Data\MachineStateData;
use Domain\Machines\Dto\MachineReport;
use Domain\Machines\Models\Machine;
use SensitiveParameter;

/**
 * Records a machine's report after checking its key.
 *
 * @extends MachineCommand<MachineReport>
 */
#[Atomic]
#[InternalCommand]
final readonly class RecordMachineReportCommand extends MachineCommand
{
    public function __construct(
        #[Target(Machine::class)]
        public string $machineId,
        #[SensitiveParameter]
        public string $key,
        public MachineStateData $state,
    ) {}
}
