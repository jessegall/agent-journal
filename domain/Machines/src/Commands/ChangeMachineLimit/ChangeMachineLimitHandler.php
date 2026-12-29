<?php

declare(strict_types=1);

namespace Domain\Machines\Commands\ChangeMachineLimit;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Machines\Data\ChangeMachineLimitData;
use Domain\Machines\Models\Machine;

/**
 * Applies the owner's new limit with the machine record locked.
 */
#[Handles(ChangeMachineLimitCommand::class)]
final readonly class ChangeMachineLimitHandler extends CommandHandler
{
    /**
     * The machine with its new agent limit.
     */
    public function handle(Machine $machine, ChangeMachineLimitData $data): Machine
    {
        $machine->changeLimit($data);

        return $machine;
    }
}
