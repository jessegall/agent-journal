<?php

declare(strict_types=1);

namespace App\Engine\Shell\Commands\StopProcess;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Drivers\Contracts\DriverRegistry;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Shell\Commands\RecordShellSegmentSignal\RecordShellSegmentSignalCommand;
use App\Engine\Shell\Contracts\ProcessLauncher;
use App\Engine\Shell\Contracts\ShellSegmentReader;
use App\Engine\Shell\Data\RecordShellSegmentSignalData;
use App\Engine\Shell\Data\StopProcessData;
use App\Engine\Shell\Dto\AssignedWork;
use App\Engine\Shell\Enums\ProcessStatus;
use App\Engine\Shell\Enums\ShellSegmentSignal;
use App\Engine\Shell\Enums\StopReason;
use App\Engine\Shell\ExitCodeReader;
use App\Engine\Shell\Jobs\StartProcess;
use App\Engine\Shell\JournalWorkReader;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\ProcessQueue;
use Generator;

#[Handles(StopProcessCommand::class)]
final readonly class StopProcessHandler extends CommandHandler
{
    public function __construct(
        private CurrentActor $actor,
        private DriverRegistry $drivers,
        private ProcessQueue $queue,
        private ShellSegmentReader $segments,
        private JournalWorkReader $works,
    ) {}

    /**
     * Stops the process with all it left running and keeps what it printed; it has its place until its machine reports
     * the end, of each segment for a command its driver moved. Without that report in the time a stop takes, and with
     * nothing of it seen running, it ends as one whose end is unknown.
     *
     * @param  StopProcessCommand  $command
     * @param  Process  $process
     * @return Generator<int, RecordShellSegmentSignalCommand|StartProcess, mixed, Process>
     */
    public function handle(StopProcessCommand $command, Process $process): Generator
    {
        // Of all processes of an agent, one may end by itself while the others are stopped.
        if ($command->reason->is(StopReason::AllRequested) && ! $process->status->isPending()) {
            return $process;
        }

        $this->works->requireStoppable($process, $this->actor->acting());

        $process->keepStopReason($command->reason, $this->stopperFor($command->reason));
        $process->keepOutput($command->output);

        $withOutput = StopProcessData::from(['output' => $process->output]);

        if ($process->status->is(ProcessStatus::Queued)) {
            $this->works->workOf($process)->ifDefined(static fn (AssignedWork $work) => $work->stop());

            $process->stop($withOutput);

            return $process;
        }

        $launcher = $this->drivers->processLauncherFor($process->processDriver());

        $segments = $this->segments->segmentsOfCall($process->tool_call_id);

        if ($this->isLost($process, [$command->processId, ...$segments->ids()], $launcher)) {
            $output = $launcher->outputOf($process->machineActorId(), $command->processId);

            // In a container the stop leaves a trace of all it could not end; what runs at a terminal only its waiter
            // sees.
            $isEndUnknown = ! $process->worksInAgentContainer();

            $process->stop(StopProcessData::fromUnseenEnd($output), $isEndUnknown);

            yield from $this->queue->fill();

            return $process;
        }

        if ($process->isMovedByDriver()) {
            $isReachable = $this->isReachable($process, $launcher);

            if ($isReachable) {
                if (! $segments->isEachStopped()) {
                    $process->requestStop();

                    $launcher->stopSegments($process->machineActorId(), $process->id, $segments->ids());

                    return $process;
                }

                if (! $process->isStopRequested()) {
                    $launcher->stopSegments($process->machineActorId(), $process->id, $segments->ids());
                }
            }

            $isContainerGone = $process->worksInAgentContainer() && ! $isReachable;
            $isEndUnknown = ! $isContainerGone && ! $segments->hasEnded();

            if ($isEndUnknown) {
                $process->stop(StopProcessData::fromUnseenEnd($process->output), $isEndUnknown);
            } else {
                $process->stop($withOutput);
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
            RecordShellSegmentSignalData::new(ShellSegmentSignal::Stopped, microtime(true), ExitCodeReader::STOPPED),
        );

        yield from $this->queue->fill();

        return $process;
    }

    /**
     * The actor who requests the stop; none for one the journal decides on itself.
     *
     * @param  StopReason  $reason
     * @return Option<Actor>
     */
    private function stopperFor(StopReason $reason): Option
    {
        if (! $reason->isRequested()) {
            return new None();
        }

        return $this->actor->acting();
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
