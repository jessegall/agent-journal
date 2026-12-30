<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\ReportMachine;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use Domain\Machines\Contracts\MachinesApi;
use Domain\Machines\Enums\MachineStatus;
use Domain\Machines\MachineFilters;
use Domain\Terminals\Data\MachineReplyData;
use Domain\Terminals\Data\TerminalAgentStartData;
use Domain\Terminals\Files\MachineWorkerFile;
use Domain\Terminals\Files\TerminalBundle;
use Domain\Terminals\Support\MachineAgentList;
use Domain\Terminals\Support\MachineProjectFiles;
use Domain\Terminals\Support\MachineRunReceipts;
use Domain\Terminals\Support\MachineStartQueue;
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
        private MachinesApi $machines,
        private MachineStartQueue $queue,
        private TerminalRunEnder $ender,
    ) {}

    /**
     * Reports whether this worker has the machine's only active connection.
     *
     * @param  ReportMachineCommand  $command
     * @return Generator<int, EndDriverRunCommand, mixed, MachineReplyData>
     */
    public function handle(ReportMachineCommand $command): Generator
    {
        $reading = $command->reading;

        $report = $this->machines->report(
            $command->machineId,
            $command->key,
            $reading->workerId,
            $reading->drivers,
            $reading->memoryMegabytes,
            $reading->freeMemoryMegabytes,
            $reading->freeDiskMegabytes,
            $reading->agentsAtOnce,
        );

        $resource = $report->machine;
        $status = $resource->status;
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

        $filters = MachineFilters::all()->only($resource->id)->withRoom();
        $machine = $this->machines->findFirst($filters)->get();
        $start = $this->queue->next($machine, $command->reading);
        $digest = $start->map(fn (): string => $this->bundle->digest());

        $project = $start->flatMap(
            fn (TerminalAgentStartData $start) => $this->files->forStart($resource, $start->session),
        );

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
            'settings' => $report->settings,
        ]);
    }
}
