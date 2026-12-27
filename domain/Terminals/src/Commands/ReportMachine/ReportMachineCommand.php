<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\ReportMachine;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\Terminals\Commands\TerminalCommand;
use Domain\Terminals\Data\MachineReadingData;
use Domain\Terminals\Data\MachineReplyData;
use Domain\Terminals\Models\Machine;
use SensitiveParameter;

/**
 * Records a worker's report after checking the key on the locked machine.
 *
 * @extends TerminalCommand<MachineReplyData>
 */
#[Atomic]
#[InternalCommand]
final readonly class ReportMachineCommand extends TerminalCommand
{
    public function __construct(
        #[Target(Machine::class)]
        public string $machineId,
        #[SensitiveParameter]
        public string $key,
        public MachineReadingData $reading,
    ) {}
}
