<?php

declare(strict_types=1);

namespace Domain\Machines\Commands\RecordMachineProgramRefused;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Machines\Data\ProgramRefusedData;
use Domain\Machines\Models\Machine;

/**
 * Keeps the reason on the machine.
 */
#[Handles(RecordMachineProgramRefusedCommand::class)]
final readonly class RecordMachineProgramRefusedHandler extends CommandHandler
{
    public function handle(RecordMachineProgramRefusedCommand $command, Machine $machine): null
    {
        $refusal = ProgramRefusedData::from(['reason' => $command->reason]);

        $machine->refusedProgram($refusal);

        return null;
    }
}
