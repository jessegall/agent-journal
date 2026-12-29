<?php

declare(strict_types=1);

namespace Domain\Machines\Commands\RecordMachineTwice;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Machines\Dto\MachineLogEntry;
use Domain\Machines\Enums\MachineLogType;
use Domain\Machines\Models\Machine;
use Domain\Machines\Models\MachineLogLine;

/**
 * Notes when the second program knocked.
 */
#[Handles(RecordMachineTwiceCommand::class)]
final readonly class RecordMachineTwiceHandler extends CommandHandler
{
    /**
     * Whether the journal knows the machine as one that runs processes.
     *
     * @param  RecordMachineTwiceCommand  $command
     * @param  Option<Machine>  $machine
     * @return bool
     */
    public function handle(RecordMachineTwiceCommand $command, Option $machine = new None()): bool
    {
        foreach ($machine as $known) {
            if ($known->process_key_digest->isDefined()) {
                $known->sawTwice();

                MachineLogLine::createOrRepeat(new MachineLogEntry(
                    $known->actor_id,
                    MachineLogType::Refused,
                    new Some($known->id),
                    new Some($command->data->door),
                    new Some($command->data->caller),
                ));

                return true;
            }
        }

        return false;
    }
}
