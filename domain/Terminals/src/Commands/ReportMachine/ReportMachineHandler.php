<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\ReportMachine;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use Domain\Terminals\Data\MachineReplyData;
use Domain\Terminals\Data\TerminalAgentStartData;
use Domain\Terminals\Enums\MachineStatus;
use Domain\Terminals\Files\MachineWorkerFile;
use Domain\Terminals\Files\TerminalBundle;
use Domain\Terminals\Models\Machine;
use Domain\Terminals\Support\MachineAddress;
use Domain\Terminals\Support\MachineAgentList;
use Domain\Terminals\Support\MachineProjectFiles;
use Domain\Terminals\Support\MachineRunReceipts;
use Domain\Terminals\Support\TerminalRunEnder;
use Generator;

/**
 * Applies a machine reading and gives the worker its current status.
 */
#[Handles(ReportMachineCommand::class)]
final readonly class ReportMachineHandler extends CommandHandler
{
    public function __construct(
        private TerminalBundle $bundle,
        private MachineProjectFiles $files,
        private MachineAgentList $agents,
        private MachineRunReceipts $receipts,
        private MachineWorkerFile $worker,
        private MachineAddress $address,
        private TerminalRunEnder $ender,
    ) {}

    /**
     * Reports whether this worker has the machine's only active connection.
     *
     * @param  ReportMachineCommand  $command
     * @param  Machine  $machine
     * @return Generator<int, EndDriverRunCommand, mixed, MachineReplyData>
     */
    public function handle(ReportMachineCommand $command, Machine $machine): Generator
    {
        $machine->report($command->reading, $command->key);

        $status = $machine->status();
        $resource = $machine->asResource();
        $stops = [];
        $stopped = [];
        $prepared = [];
        $snapshotRuns = [];

        if ($status->is(MachineStatus::Online)) {
            foreach ($this->files->refresh($resource) as $run) {
                $this->ender->end($run->startData()->token, __('terminals.machines.copy_refused'));
            }

            $stopped = $this->receipts->confirmStops($resource, $command->reading);

            foreach ($stopped as $runId) {
                yield new EndDriverRunCommand($runId);
            }

            $stops = $this->receipts->stopsFor($resource, $command->reading);
            $prepared = $this->receipts->preparationsOf($resource, $command->reading);
            $snapshotRuns = $this->receipts->snapshotRuns($resource);

            $this->receipts->confirmReturns($resource, $command->reading);
        }

        $start = $machine->nextStart($command->reading);
        $digest = $start->map(fn (): string => $this->bundle->digest());
        $project = $start->flatMap(fn (TerminalAgentStartData $start) => $this->files->forStart($resource, $start->session));

        return MachineReplyData::from([
            'status' => $status,
            'label' => $status->label(),
            'name' => $machine->name->get(),
            'start' => $start,
            'clientDigest' => $digest,
            'project' => $project,
            'agents' => $this->agents->forMachine($resource),
            'stops' => $stops,
            'stopped' => $stopped,
            'room' => $machine->room(),
            'prepared' => $prepared,
            'workerUpdate' => $this->worker->updateFor($command->reading),
            'snapshotRuns' => $snapshotRuns,
            'settings' => $this->address->settings(),
        ]);
    }
}
