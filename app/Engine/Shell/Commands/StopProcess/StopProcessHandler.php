<?php

declare(strict_types=1);

namespace App\Engine\Shell\Commands\StopProcess;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Shell\Commands\RecordShellSegmentSignal\RecordShellSegmentSignalCommand;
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
use App\Engine\Shell\ProcessMachine;
use App\Engine\Shell\ProcessMachineResolver;
use App\Engine\Shell\ProcessQueue;
use App\Engine\Shell\Segments\Dto\ShellCallProgress;
use Generator;

#[Handles(StopProcessCommand::class)]
final readonly class StopProcessHandler extends CommandHandler
{
    public function __construct(
        private CurrentActor $actor,
        private ProcessMachineResolver $machines,
        private ProcessQueue $queue,
        private ShellSegmentReader $segments,
        private JournalWorkReader $works,
        private ActorResolver $actors,
    ) {}

    /**
     * Stops the process with all it left running and keeps what it printed; it has its place until its machine reports
     * the end, of each segment for a command its driver moved. Without that report in the time a stop takes, and with
     * nothing of it seen running, it ends as one whose end is unknown. Of a command the driver stopped whose line was not
     * wrapped, only the reason is kept: its driver reports the end.
     *
     * @param  StopProcessCommand  $command
     * @param  Process  $process
     * @return Generator<int, RecordShellSegmentSignalCommand|StartProcess, mixed, Process>
     */
    public function handle(StopProcessCommand $command, Process $process): Generator
    {
        // Of all processes of an agent, one may end by itself while the others are stopped.
        if ($command->reason->isOfSeveral() && ! $process->status->isPending()) {
            return $process;
        }

        $this->works->assertStoppable($process, $this->actor->acting());

        $process->keepStopReason($command->reason, $this->stopperFor($command, $process));
        $process->keepOutput($command->output);

        $segments = $this->segments->segmentsOfCall($process->tool_call_id);

        if ($command->reason->is(StopReason::Driver) && $segments->ids() === []) {
            return $process;
        }

        $withOutput = StopProcessData::from(['output' => $process->output]);

        if ($process->status->is(ProcessStatus::Queued)) {
            $this->works->workOf($process)->ifDefined(static fn (AssignedWork $work) => $work->stop());

            $process->stop($withOutput);

            return $process;
        }

        $machine = $this->machines->at($process->location());

        // Nothing of it runs on its machine, so there is nothing to ask of it.
        if ($command->reason->is(StopReason::EndedWhileAway)) {
            $process->stop(StopProcessData::from(['output' => $machine->output()]));

            yield from $this->queue->fill();

            return $process;
        }

        if ($this->isLost($process, $segments, $machine)) {
            $output = $machine->output();

            // In a container the stop leaves a trace of all it could not end; what runs at a terminal only its waiter
            // sees.
            $isEndUnknown = $process->isPlaced() || ! $process->worksInAgentContainer();

            $process->stop(StopProcessData::fromUnseenEnd($output), $isEndUnknown);

            yield from $this->queue->fill();

            return $process;
        }

        if ($process->isMovedByDriver()) {
            $isReachable = $this->isReachable($process, $machine);

            if ($isReachable) {
                if (! $segments->isEachStopped()) {
                    $process->requestStop();

                    $machine->stopSegments($segments->ids());

                    return $process;
                }

                if (! $process->stopping()->isRequested()) {
                    $machine->stopSegments($segments->ids());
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

        $output = $machine->output();

        if (! $machine->stop()) {
            $process->requestStopOnce();

            return $process;
        }

        $process->stop(StopProcessData::from(['output' => $output]));

        yield new RecordShellSegmentSignalCommand(
            $process->id,
            RecordShellSegmentSignalData::new(ShellSegmentSignal::Stopped, microtime(true), ExitCodeReader::STOPPED),
        );

        yield from $this->queue->fill();

        return $process;
    }

    /**
     * The actor who requests the stop, which is that of the process when it asked its own driver; none for one the journal
     * or the driver decides on itself.
     *
     * @param  StopProcessCommand  $command
     * @param  Process  $process
     * @return Option<Actor>
     */
    private function stopperFor(StopProcessCommand $command, Process $process): Option
    {
        if ($command->isAskedByAgent) {
            return new Some($this->actors->actorOf($process->actor_id));
        }

        if (! $command->reason->isRequested()) {
            return new None();
        }

        return $this->actor->acting();
    }

    /**
     * Whether the stop of the process is overdue while nothing of it is seen running.
     */
    private function isLost(Process $process, ShellCallProgress $segments, ProcessMachine $machine): bool
    {
        return $process->stopping()->isOverdue() && ! $machine->isSeenRunning($segments->ids());
    }

    /**
     * Whether something beside the agent can end its programs: its container, or the waiter of its terminal.
     */
    private function isReachable(Process $process, ProcessMachine $machine): bool
    {
        if ($process->worksInAgentContainer()) {
            return $machine->refusal()->isEmpty();
        }

        return $process->hasOpenTerminal();
    }
}
