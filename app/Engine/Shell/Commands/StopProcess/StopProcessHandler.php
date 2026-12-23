<?php

declare(strict_types=1);

namespace App\Engine\Shell\Commands\StopProcess;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Drivers\Contracts\DriverRegistry;
use App\Engine\Shell\Commands\RecordShellSegmentSignal\RecordShellSegmentSignalCommand;
use App\Engine\Shell\Contracts\ProcessLauncher;
use App\Engine\Shell\Contracts\ShellSegmentReader;
use App\Engine\Shell\Data\RecordShellSegmentSignalData;
use App\Engine\Shell\Data\StopProcessData;
use App\Engine\Shell\Enums\ProcessStatus;
use App\Engine\Shell\Enums\ShellSegmentSignal;
use App\Engine\Shell\Jobs\StartProcess;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\ProcessQueue;
use Generator;

#[Handles(StopProcessCommand::class)]
final readonly class StopProcessHandler extends CommandHandler
{
    /**
     * The exit code of a program that was stopped.
     */
    private const int STOPPED_EXIT_CODE = 143;

    public function __construct(
        private DriverRegistry $drivers,
        private ProcessQueue $queue,
        private ShellSegmentReader $segments,
    ) {}

    /**
     * Stops the process, keeps what it printed, and reports its end when nobody else does. One at a terminal is asked
     * to end and keeps its place until the terminal reports that, or until that terminal is gone for good. A command
     * its driver moved to the background is asked to end while a segment of it runs, and stops once none does; what it
     * left running after its own end is ended too.
     *
     * @param  StopProcessCommand  $command
     * @param  Process  $process
     * @return Generator<int, RecordShellSegmentSignalCommand|StartProcess, mixed, Process>
     */
    public function handle(StopProcessCommand $command, Process $process): Generator
    {
        $withoutOutput = StopProcessData::from([]);

        if ($process->status->is(ProcessStatus::Queued)) {
            $process->stop($withoutOutput);

            return $process;
        }

        $launcher = $this->drivers->processLauncherFor($process->processDriver());

        if ($process->isMovedByDriver()) {
            $segments = $this->segments->segmentsOfCall($process->tool_call_id);
            $isReachable = $this->isReachable($process, $launcher);

            if ($isReachable && $segments->isRunning()) {
                $process->requestStop();

                $launcher->stopSegments($process->machineActorId(), $process->id, $segments->ids());

                return $process;
            }

            if ($isReachable && ! $process->isStopRequested()) {
                $launcher->stopSegments($process->machineActorId(), $process->id, $segments->ids());
            }

            $isContainerGone = $process->worksInAgentContainer() && ! $isReachable;
            $isEndUnknown = ! $isContainerGone && ! $segments->hasEnded();

            $process->stop($withoutOutput, $isEndUnknown);

            yield from $this->queue->fill();

            return $process;
        }

        $output = $launcher->outputOf($process->machineActorId(), $command->processId);

        if ($process->isLostWithTerminal()) {
            $process->stop(StopProcessData::from(['output' => $output]), isEndUnknown: true);

            yield from $this->queue->fill();

            return $process;
        }

        if (! $launcher->stop($process->machineActorId(), $command->processId)) {
            if (! $process->isStopRequested()) {
                $process->requestStop();
            }

            return $process;
        }

        $process->stop(StopProcessData::from(['output' => $output]));

        yield new RecordShellSegmentSignalCommand(
            $command->processId,
            RecordShellSegmentSignalData::new(ShellSegmentSignal::Stopped, microtime(true), self::STOPPED_EXIT_CODE),
        );

        yield from $this->queue->fill();

        return $process;
    }

    /**
     * Whether something beside the agent can end its programs: its container, or the waiter of its terminal.
     */
    private function isReachable(Process $process, ProcessLauncher $launcher): bool
    {
        if ($process->worksInAgentContainer()) {
            return $launcher->refusalFor($process->machineActorId())->isEmpty();
        }

        return $process->hasOpenTerminal();
    }
}
