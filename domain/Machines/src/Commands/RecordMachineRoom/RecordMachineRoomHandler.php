<?php

declare(strict_types=1);

namespace Domain\Machines\Commands\RecordMachineRoom;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Machines\Models\Machine;

/**
 * Keeps the room of the event, unless it was had before.
 */
#[Handles(RecordMachineRoomCommand::class)]
final readonly class RecordMachineRoomHandler extends CommandHandler
{
    /**
     * Whether the journal knows the machine as one that runs processes.
     *
     * @param  RecordMachineRoomCommand  $command
     * @param  Option<Machine>  $machine
     * @return bool
     */
    public function handle(RecordMachineRoomCommand $command, Option $machine = new None()): bool
    {
        foreach ($machine as $known) {
            if ($known->process_key_digest->isDefined()) {
                $known->reportRoom($command->data);

                return true;
            }
        }

        return false;
    }
}
