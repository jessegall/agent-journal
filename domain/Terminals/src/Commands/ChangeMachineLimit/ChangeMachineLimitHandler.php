<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\ChangeMachineLimit;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Terminals\Data\ChangeMachineLimitData;
use Domain\Terminals\Models\Machine;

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
