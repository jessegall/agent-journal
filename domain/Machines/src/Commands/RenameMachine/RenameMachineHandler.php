<?php

declare(strict_types=1);

namespace Domain\Machines\Commands\RenameMachine;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Machines\Data\RenameMachineData;
use Domain\Machines\Models\Machine;

/**
 * Gives a machine its new name.
 */
#[Handles(RenameMachineCommand::class)]
final readonly class RenameMachineHandler extends CommandHandler
{
    /**
     * The machine under its new name.
     */
    public function handle(Machine $machine, RenameMachineData $data): Machine
    {
        $machine->rename($data);

        return $machine;
    }
}
