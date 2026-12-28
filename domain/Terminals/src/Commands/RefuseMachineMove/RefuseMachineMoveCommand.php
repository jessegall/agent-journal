<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\RefuseMachineMove;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\Terminals\Commands\TerminalCommand;
use Domain\Terminals\Models\MachineAgent;

/**
 * Records that a pending move is not possible, and ends it when it no longer can be or has not been for too long.
 *
 * @extends TerminalCommand<null>
 */
#[Atomic]
#[InternalCommand]
final readonly class RefuseMachineMoveCommand extends TerminalCommand
{
    public function __construct(
        #[Target(MachineAgent::class)]
        public string $machineAgentId,
    ) {}
}
