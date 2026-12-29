<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use Domain\Machines\Contracts\MachineContract;
use Domain\Machines\Contracts\MachinesApi;
use Domain\Terminals\Models\MachineAgent;
use Domain\Terminals\Models\TerminalChat;

/**
 * Says whether the machine with a child agent's copy is connected.
 */
final readonly class CopyReach
{
    public function __construct(private MachinesApi $machines) {}

    /**
     * Whether the machine the agent of the chat was put on is online, or for one without such a machine, whether a
     * terminal of the same user is connected.
     */
    public function isConnected(TerminalChat $chat): bool
    {
        foreach (MachineAgent::query()->forRun($chat->driver_run_id)->option() as $run) {
            return $this->machines->findById($run->machine_id)
                ->filter(static fn (MachineContract $machine): bool => $machine->isOnline)
                ->isDefined();
        }

        return TerminalChat::query()->forOwner($chat->owner_id)->connected()->exists();
    }
}
