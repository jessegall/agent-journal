<?php

declare(strict_types=1);

namespace Domain\Machines\Jobs;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Contracts\Job;
use Domain\Machines\Commands\RecordMachineProgramRefused\RecordMachineProgramRefusedCommand;
use Domain\Machines\Data\ProgramChoiceData;
use Domain\Machines\Enums\SignedRequest;
use Domain\Machines\Models\Machine;
use Domain\Machines\Models\MachineProgram;
use Domain\Machines\Support\ConnectionService;
use Domain\Machines\Support\OrderKey;
use Domain\Machines\Support\ProgramDownload;
use Domain\Machines\Support\ProgramOffer;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\Backoff;
use Illuminate\Queue\Attributes\Tries;

/**
 * Signs the choice of the program for one machine and sends it with the files it is checked with.
 */
#[Tries(3)]
#[Backoff([60, 300])]
final class SendProgram implements Job, ShouldQueue
{
    public string $connection = 'long';

    public function __construct(public readonly string $machineId) {}

    /**
     * The keys are fetched as it is sent, as they expire within days.
     */
    public function handle(
        CommandBus $commands,
        ProgramDownload $download,
        ProgramOffer $offer,
        ConnectionService $service,
        OrderKey $key,
    ): void {
        $version = $download->version();

        foreach (Machine::query()->runningProcesses()->whereKey($this->machineId)->option() as $machine) {
            if (! $machine->needsProgram($version)) {
                return;
            }

            foreach (MachineProgram::kept($version) as $program) {
                $carried = $offer->carried($version, $machine->system->get());

                $choice = ProgramChoiceData::from([
                    'machine' => $machine->id,
                    'meeting' => $machine->process_meeting_id->get(),
                    'version' => $version,
                    'list' => $program->list_digest,
                    'signedAt' => now()->getTimestamp(),
                ]);

                $signed = $key->sign(SignedRequest::Program, $choice);

                foreach ($service->passProgram($machine->id, $signed->bodyCarrying($carried)) as $answer) {
                    if ($answer->isRefusal()) {
                        $commands->dispatch(new RecordMachineProgramRefusedCommand($machine->id, $answer->reason));
                    }
                }
            }
        }
    }
}
