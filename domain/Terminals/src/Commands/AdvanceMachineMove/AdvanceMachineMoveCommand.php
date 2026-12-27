<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\AdvanceMachineMove;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\Terminals\Commands\TerminalCommand;
use Domain\Terminals\Models\Machine;
use Domain\Terminals\Models\MachineAgent;
use Domain\Terminals\Models\TerminalChat;

/**
 * Advances one move while both its source reservation and destination are locked.
 *
 * @extends TerminalCommand<null>
 */
#[Atomic]
#[InternalCommand]
final readonly class AdvanceMachineMoveCommand extends TerminalCommand
{
    public function __construct(
        #[Target(MachineAgent::class)]
        public string $machineAgentId,
        #[Target(Machine::class)]
        public string $destinationId,
        #[Target(TerminalChat::class)]
        public string $terminalChatId,
    ) {}
}
