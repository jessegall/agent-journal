<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\PrepareMachineChat;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Chat\Dto\ChatMachineStart;
use Domain\Terminals\Commands\TerminalCommand;
use Domain\Terminals\Models\Machine;

/**
 * Prepares a new chat's authenticated run on a connected machine.
 *
 * @extends TerminalCommand<null>
 */
#[Atomic]
#[InternalCommand]
final readonly class PrepareMachineChatCommand extends TerminalCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Machine::class)]
        public string $machineId,
        public ChatMachineStart $start,
    ) {}
}
