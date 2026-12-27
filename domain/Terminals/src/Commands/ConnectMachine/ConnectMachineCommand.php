<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\ConnectMachine;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\Terminals\Commands\TerminalCommand;
use Domain\Terminals\Data\ConnectMachineData;
use Domain\Terminals\Models\Machine;
use Domain\Terminals\Resources\MachineResource;
use SensitiveParameter;

/**
 * Uses a line to connect one machine and register its key digest.
 *
 * @extends TerminalCommand<MachineResource>
 */
#[InternalCommand]
final readonly class ConnectMachineCommand extends TerminalCommand
{
    public function __construct(
        #[Target(Machine::class)]
        public string $machineId,
        #[SensitiveParameter]
        public string $code,
        public ConnectMachineData $data,
    ) {}
}
