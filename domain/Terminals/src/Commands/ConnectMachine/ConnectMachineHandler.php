<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\ConnectMachine;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Terminals\Models\Machine;

/**
 * Binds a machine's key while holding the line's record lock.
 */
#[Handles(ConnectMachineCommand::class)]
final readonly class ConnectMachineHandler extends CommandHandler
{
    /**
     * Connects the machine once the line and name are accepted.
     */
    public function handle(ConnectMachineCommand $command, Machine $machine): Machine
    {
        $machine->connect($command->data, $command->code);

        return $machine;
    }
}
