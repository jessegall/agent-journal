<?php

declare(strict_types=1);

namespace Domain\Machines\Commands\RecordMachineGone;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Machines\Data\MachineGoneData;
use Domain\Machines\Models\Machine;

/**
 * Notes since when the machine is away.
 */
#[Handles(RecordMachineGoneCommand::class)]
final readonly class RecordMachineGoneHandler extends CommandHandler
{
    /**
     * Whether the journal knows the machine as one that runs processes.
     *
     * @param  RecordMachineGoneCommand  $command
     * @param  Option<Machine>  $machine
     * @return bool
     */
    public function handle(RecordMachineGoneCommand $command, Option $machine = new None()): bool
    {
        foreach ($machine as $known) {
            if ($known->process_key_digest->isDefined()) {
                $gone = MachineGoneData::from(['at' => $command->at]);

                $known->lost($gone);

                return true;
            }
        }

        return false;
    }
}
