<?php

declare(strict_types=1);

namespace Domain\Machines\Commands\ApproveMachineRoom;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Machines\Data\ApproveRoomData;
use Domain\Machines\Models\Machine;

/**
 * Raises what the owner approved to what the machine reports.
 */
#[Handles(ApproveMachineRoomCommand::class)]
final readonly class ApproveMachineRoomHandler extends CommandHandler
{
    /**
     * The machine of the actor with its larger room.
     */
    public function handle(Actor $actor, Machine $machine, ApproveRoomData $data): Machine
    {
        $machine->approveMoreRoom($actor, $data);

        return $machine;
    }
}
