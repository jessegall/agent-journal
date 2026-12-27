<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\ReportMachineWait;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\Terminals\Commands\TerminalCommand;
use Domain\Terminals\Models\MachineAgent;

/**
 * Announces a machine run whose worker has been quiet for ten minutes.
 *
 * @extends TerminalCommand<null>
 */
#[Atomic]
#[InternalCommand]
final readonly class ReportMachineWaitCommand extends TerminalCommand
{
    public function __construct(
        #[Target(MachineAgent::class)]
        public string $machineAgentId,
    ) {}
}
