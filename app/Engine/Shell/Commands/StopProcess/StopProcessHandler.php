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
     * Stops the process with all it left running, and keeps what it printed. It has its place until its machine reports
     * the end, of each segment for a command its driver moved to the background. Without that report in the time a stop
     * takes, and with nothing of it seen running, it ends as one whose end is unknown.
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

        $segments = $this->segments->segmentsOfCall($process->tool_call_id);

        if ($this->isLost($process, [$command->processId, ...$segments->ids()], $launcher)) {
            $output = $launcher->outputOf($process->machineActorId(), $command->processId);

            $process->stop(StopProcessData::fromUnseenEnd($output), isEndUnknown: true);

            yield from $this->queue->fill();

            return $process;
        }

        if ($process->isMovedByDriver()) {
            $isReachable = $this->isReachable($process, $launcher);

            if ($isReachable && ! $segments->isEachStopped()) {
                $process->requestStop();

                $launcher->stopSegments($process->machineActorId(), $process->id, $segments->ids());

                return $process;
            }

            if ($isReachable && ! $process->isStopRequested()) {
                $launcher->stopSegments($process->machineActorId(), $process->id, $segments->ids());
            }

            $isContainerGone = $process->worksInAgentContainer() && ! $isReachable;
            $isEndUnknown = ! $isContainerGone && ! $segments->hasEnded();

            if ($isEndUnknown) {
                $process->stop(StopProcessData::fromUnseenEnd($process->output), $isEndUnknown);
            } else {
                $process->stop($withoutOutput);
            }

            yield from $this->queue->fill();

            return $process;
        }

        $output = $launcher->outputOf($process->machineActorId(), $command->processId);

        if (! $launcher->stop($process->machineActorId(), $command->processId)) {
            $process->requestStopOnce();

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
     * Whether the stop of the process is overdue while nothing of it is seen running.
     *
     * @param  Process  $process
     * @param  list<string>  $ids  of the process and its segments
     * @param  ProcessLauncher  $launcher
     * @return bool
     */
    private function isLost(Process $process, array $ids, ProcessLauncher $launcher): bool
    {
        return $process->isStopOverdue() && ! $launcher->isSeenRunning($process->machineActorId(), $ids);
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
