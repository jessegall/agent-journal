<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\StartMachineAgent;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Core\Agents\Data\StartedConversationData;
use Domain\Core\Agents\Dto\MachineAgentStart;
use Domain\Terminals\Commands\TerminalCommand;
use Domain\Terminals\Models\Machine;

/**
 * Starts a conversation and reserves a run on the named machine in one transaction.
 *
 * @extends TerminalCommand<StartedConversationData>
 */
#[Atomic]
#[InternalCommand]
final readonly class StartMachineAgentCommand extends TerminalCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Machine::class)]
        public string $machineId,
        public MachineAgentStart $start,
    ) {}
}
