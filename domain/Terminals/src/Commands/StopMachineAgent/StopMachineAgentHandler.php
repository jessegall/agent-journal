<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\StopMachineAgent;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Terminals\Models\MachineAgent;

/**
 * Records a stop request until the machine answers.
 */
#[Handles(StopMachineAgentCommand::class)]
final readonly class StopMachineAgentHandler extends CommandHandler
{
    /**
     * The run with its stop pending.
     */
    public function handle(MachineAgent $machineAgent): MachineAgent
    {
        $machineAgent->requestStop();

        return $machineAgent;
    }
}
