<?php

declare(strict_types=1);

namespace Domain\Machines\Commands\OfferMachine;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Machines\Models\Machine;

/**
 * Records a new line in the user's machines.
 */
#[Handles(OfferMachineCommand::class)]
final readonly class OfferMachineHandler extends CommandHandler
{
    /**
     * Opens a line on the machine, or makes the pending machine that owns it.
     *
     * @param  Actor  $actor
     * @param  Option<Machine>  $machine
     * @return void
     */
    public function handle(Actor $actor, Option $machine = new None()): void
    {
        foreach ($machine as $known) {
            $known->offerAgain($actor);

            return;
        }

        Machine::create($actor);
    }
}
