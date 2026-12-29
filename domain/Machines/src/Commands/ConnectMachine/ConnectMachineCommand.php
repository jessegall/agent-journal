<?php

declare(strict_types=1);

namespace Domain\Machines\Commands\ConnectMachine;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\Machines\Commands\MachineCommand;
use Domain\Machines\Data\ConnectMachineData;
use Domain\Machines\Models\Machine;
use Domain\Machines\Resources\MachineResource;
use SensitiveParameter;

/**
 * Uses a line to connect one machine and register its key digest.
 *
 * @extends MachineCommand<MachineResource>
 */
#[InternalCommand]
final readonly class ConnectMachineCommand extends MachineCommand
{
    public function __construct(
        #[Target(Machine::class)]
        public string $machineId,
        #[SensitiveParameter]
        public string $code,
        public ConnectMachineData $data,
    ) {}
}
