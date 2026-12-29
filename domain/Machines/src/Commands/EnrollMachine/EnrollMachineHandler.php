<?php

declare(strict_types=1);

namespace Domain\Machines\Commands\EnrollMachine;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Machines\Dto\MachineLogEntry;
use Domain\Machines\Enums\EnrollOutcome;
use Domain\Machines\Enums\MachineLogType;
use Domain\Machines\Models\MachineLogLine;
use Domain\Machines\Models\MachineOffer;

/**
 * Puts the request on the line, unless the line is gone or has the request of another key.
 */
#[Handles(EnrollMachineCommand::class)]
final readonly class EnrollMachineHandler extends CommandHandler
{
    /**
     * What became of the request.
     *
     * @param  EnrollMachineCommand  $command
     * @param  Option<MachineOffer>  $offer
     * @return EnrollOutcome
     */
    public function handle(EnrollMachineCommand $command, Option $offer = new None()): EnrollOutcome
    {
        foreach ($offer as $line) {
            $outcome = $line->request($command->data);

            if ($outcome->is(EnrollOutcome::LineTaken)) {
                MachineLogLine::createOrRepeat(new MachineLogEntry(
                    $line->actor_id,
                    MachineLogType::Refused,
                    door: new Some($command->data->door),
                    caller: new Some($command->data->caller),
                ));
            }

            return $outcome;
        }

        return EnrollOutcome::NoLine;
    }
}
