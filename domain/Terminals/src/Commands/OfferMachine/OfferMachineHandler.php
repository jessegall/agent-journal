<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\OfferMachine;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Terminals\Dto\MachineLine;
use Domain\Terminals\Models\Machine;

/**
 * Records a new line in the user's machines.
 */
#[Handles(OfferMachineCommand::class)]
final readonly class OfferMachineHandler extends CommandHandler
{
    /**
     * Makes the pending machine that owns the line.
     */
    public function handle(Actor $actor): MachineLine
    {
        $machine = Machine::create($actor);
        $code = $machine->oneTimeCode()->get();

        return new MachineLine($code, $machine->code_expires_at);
    }
}
