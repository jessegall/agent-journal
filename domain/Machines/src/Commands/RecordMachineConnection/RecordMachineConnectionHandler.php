<?php

declare(strict_types=1);

namespace Domain\Machines\Commands\RecordMachineConnection;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Machines\Dto\MachineLogEntry;
use Domain\Machines\Enums\MachineLogType;
use Domain\Machines\Jobs\SendProgram;
use Domain\Machines\Jobs\TellConnections;
use Domain\Machines\Models\Machine;
use Domain\Machines\Models\MachineLogLine;
use Domain\Machines\Support\ProgramDownload;
use Generator;

/**
 * Keeps what the machine sent, and sends the yes again to one that has none yet.
 */
#[Handles(RecordMachineConnectionCommand::class)]
final readonly class RecordMachineConnectionHandler extends CommandHandler
{
    public function __construct(private ProgramDownload $download) {}

    /**
     * Whether the journal knows the machine as one that runs processes.
     *
     * @param  RecordMachineConnectionCommand  $command
     * @param  Option<Machine>  $machine
     * @return Generator<int, TellConnections|SendProgram, mixed, bool>
     */
    public function handle(RecordMachineConnectionCommand $command, Option $machine = new None()): Generator
    {
        foreach ($machine as $known) {
            if ($known->process_key_digest->isDefined()) {
                $turned = $known->turnedAnswers($command->data);

                $known->connectedThrough($command->data);

                MachineLogLine::createOrRepeat(new MachineLogEntry(
                    $known->actor_id,
                    MachineLogType::Connected,
                    new Some($known->id),
                    new Some($command->data->door),
                    new Some($command->data->caller),
                ));

                foreach ($turned as $type) {
                    MachineLogLine::createOrRepeat(new MachineLogEntry($known->actor_id, $type, new Some($known->id)));
                }

                if (! $command->data->hasYes) {
                    yield new TellConnections(yesFor: new Some($known->id));
                } elseif ($this->download->isDueFor($known)) {
                    yield new SendProgram($known->id);
                }

                return true;
            }
        }

        return false;
    }
}
