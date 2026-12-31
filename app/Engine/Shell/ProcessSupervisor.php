<?php

declare(strict_types=1);

namespace App\Engine\Shell;

use App\Engine\Bus\Command;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\QueryPlans\Attributes\ReadsWholeTable;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\Models\DriverRunHookCall;
use App\Engine\Settings\Contracts\Settings;
use App\Engine\Shell\Commands\CreateNativeProcess\CreateNativeProcessCommand;
use App\Engine\Shell\Commands\FinishProcess\FinishProcessCommand;
use App\Engine\Shell\Commands\KeepProcess\KeepProcessCommand;
use App\Engine\Shell\Commands\MeasureProcessLine\MeasureProcessLineCommand;
use App\Engine\Shell\Commands\RecordFailedStop\RecordFailedStopCommand;
use App\Engine\Shell\Commands\RecordShellSegmentSignal\RecordShellSegmentSignalCommand;
use App\Engine\Shell\Commands\RecordSilentProcess\RecordSilentProcessCommand;
use App\Engine\Shell\Commands\RequestProcessReview\RequestProcessReviewCommand;
use App\Engine\Shell\Commands\StopIdleProcess\StopIdleProcessCommand;
use App\Engine\Shell\Commands\StopProcess\StopProcessCommand;
use App\Engine\Shell\Contracts\ShellSegmentReader;
use App\Engine\Shell\Data\FinishProcessData;
use App\Engine\Shell\Data\RecordShellSegmentSignalData;
use App\Engine\Shell\Data\StopIdleProcessData;
use App\Engine\Shell\Enums\ProcessorUse;
use App\Engine\Shell\Enums\ShellSegmentSignal;
use App\Engine\Shell\Enums\StopReason;
use App\Engine\Shell\Exceptions\ProcessRefused;
use App\Engine\Shell\Jobs\StartProcess;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\Progress\ProcessProgressReader;
use App\Engine\Shell\Segments\Dto\ShellCallProgress;
use Spatie\LaravelData\Optional;
use Throwable;

/**
 * Follows every process that runs in the background: requests a review after every few minutes of one that is quiet,
 * stops one that shows no sign of life, and finishes one that ended without a report. A server and work of the journal
 * itself are neither reviewed nor stopped.
 */
#[ReadsWholeTable(
    'the calls of a short stretch of time, over all running agents, where every hook writes',
    ['driver_run_hook_calls'],
)]
final readonly class ProcessSupervisor
{
    /**
     * The setting for the minutes a process runs between two reviews of it.
     */
    public const string REVIEW_EVERY_MINUTES = 'engine.background_command_ask_minutes';

    /**
     * The default of that setting.
     */
    public const int REVIEW_EVERY_MINUTES_DEFAULT = 5;

    /**
     * The setting for the minutes a review waits for a reply of its agent before the process is stopped. One that prints
     * or computes is only reviewed this often.
     */
    public const string STOP_AFTER_MINUTES = 'engine.background_command_stop_minutes';

    /**
     * The default of that setting.
     */
    public const int STOP_AFTER_MINUTES_DEFAULT = 60;

    /**
     * The minutes after which a process runs long: also one that is at work gets a review then.
     */
    public const int LONG_MINUTES = 15;

    /**
     * The setting for the minutes a process may use no processor time and print nothing before it is stopped; zero
     * leaves it to its agent.
     */
    public const string STOP_IDLE_AFTER_MINUTES = 'engine.idle_command_stop_minutes';

    /**
     * The default of that setting.
     */
    public const int STOP_IDLE_AFTER_MINUTES_DEFAULT = 3;

    /**
     * The name of its round over the running processes.
     */
    private const string ROUND = 'supervised-processes';

    /**
     * How many commands of native children one round looks at, the oldest first.
     */
    private const int ROUND_LIMIT = 200;

    /**
     * How many hours after its request a command of a native child without a process is still found.
     */
    private const int NATIVE_HOURS = 2;

    /**
     * The seconds the driver has to report the end of a command after its last segment stopped.
     */
    private const int REPORT_SECONDS = 60;

    /**
     * The seconds without output after which a test or build that works is noted.
     */
    private const int SILENT_SECONDS = 60;

    /**
     * The same for one whose work runs on another machine.
     */
    private const int SILENT_ELSEWHERE_SECONDS = 120;

    public function __construct(
        private CommandBus $commands,
        private ShellSegmentReader $segments,
        private ProcessMachineResolver $machines,
        private Settings $settings,
        private ProcessActivityReader $activities,
        private ProcessorTimeCache $times,
        private ProcessStartReader $starts,
        private ProcessRound $round,
        private ProcessWaitRecorder $waits,
        private ProcessProgressReader $progress,
        private ProcessPlaceResolver $places,
    ) {}

    /**
     * Follows every process that runs in the background and the commands of native children that run for long, and
     * measures the line of those that wait.
     */
    public function __invoke(): void
    {
        $this->followLongCommandsOfNatives();

        $running = Process::query()->runningInBackground()->withMachineRuns();

        foreach ($this->round->next(self::ROUND, $running) as $process) {
            try {
                $this->supervise($process);
            } catch (Throwable $failure) {
                // One process that cannot be looked at leaves the others watched.
                report($failure);
            }
        }

        $this->commands->dispatch(new MeasureProcessLineCommand());
    }

    /**
     * Follows the running processes of a run that ended.
     */
    public function superviseAllOf(string $runId): void
    {
        foreach (Process::query()->runningInBackgroundIn($runId)->withMachineRuns()->get() as $process) {
            $this->supervise($process);
        }
    }

    /**
     * Ends the process whose end was requested, once the segment that stopped was the last of it to run.
     */
    public function superviseStopOf(string $segmentId): void
    {
        foreach ($this->segments->segment($segmentId) as $segment) {
            $this->superviseStopIn($segment->callId);
        }
    }

    /**
     * Ends the process of the tool call whose end was requested, once nothing of it runs any more.
     */
    public function superviseStopIn(string $callId): void
    {
        foreach (Process::query()->stoppingInCall($callId)->get() as $process) {
            $this->supervise($process);
        }
    }

    /**
     * Creates the process of each command a native child runs since the minutes of a review, as a quick one gets none.
     */
    private function followLongCommandsOfNatives(): void
    {
        $until = now()->subMinutes(max(1, $this->settings->numberOf(self::REVIEW_EVERY_MINUTES)));
        $from = $until->copy()->subHours(self::NATIVE_HOURS);

        $requests = DriverRunHookCall::queryUnder(DriverRun::query()->notEnded())
            ->unfollowedShellsOfNatives($from, $until)
            ->oldest('id')
            ->limit(self::ROUND_LIMIT)
            ->get(['id', 'driver_run_id']);

        foreach ($requests as $request) {
            if ($this->segments->segmentsOfCall($request->id)->isRunning()) {
                $this->commands->dispatch(new CreateNativeProcessCommand($request->driver_run_id, $request->id));
            }
        }
    }

    /**
     * Sends what the process needs now; one that ended in the meantime needs nothing.
     */
    private function supervise(Process $process): void
    {
        if ($this->recordWaitOf($process)) {
            return;
        }

        if ($this->isSilentlyWorking($process)) {
            $this->commands->dispatch(new RecordSilentProcessCommand($process->id));
        }

        foreach ($this->nextStepFor($process) as $command) {
            try {
                $this->commands->dispatch($command);
            } catch (ProcessRefused) {
                return;
            }
        }
    }

    /**
     * Whether a running test or build works without printing: for a minute while it uses the processor, or, as the
     * processor of another machine is not seen, for two minutes on one that does its work there.
     */
    private function isSilentlyWorking(Process $process): bool
    {
        $isLeftAlone = ! $process->type->isHeavy() || $process->wasSilent() || $process->isWaiting()
            || $process->isMovedByDriver() || $process->isJournalWork();

        $seconds = $process->is_external ? self::SILENT_ELSEWHERE_SECONDS : self::SILENT_SECONDS;

        if ($isLeftAlone || ! $process->review()->hasRunFor(intdiv($seconds, 60))) {
            return false;
        }

        $latest = now()->subSeconds($seconds)->getTimestamp();

        $hasPrinted = $this->machines->at($process->location())
            ->lastPrintedAt()
            ->filter(static fn (int $at): bool => $at > $latest)
            ->isDefined();

        return ! $hasPrinted && ($process->is_external || $this->usesProcessor($process));
    }

    /**
     * Whether the process is seen to use the processor.
     */
    private function usesProcessor(Process $process): bool
    {
        $segments = $this->segments->segmentsOfCall($process->tool_call_id);

        return $this->times->useOf($process->machineActorId(), $segments->ids()) === ProcessorUse::Working;
    }

    /**
     * Keeps what the output of a process says about waiting, and says whether that changed something. Of a command its
     * driver moved only the driver has the output.
     */
    private function recordWaitOf(Process $process): bool
    {
        if ($process->isJournalWork() || $process->isMovedByDriver()) {
            return false;
        }

        $machine = $this->machines->at($process->location());
        $signal = $machine->output()->flatMap($this->progress->waitIn(...));

        foreach ($signal as $isWaiting) {
            return $this->waits->record($process, $isWaiting);
        }

        return false;
    }

    /**
     * What the process needs now: its end, or what the time it runs requires.
     *
     * @param  Process  $process
     * @return Option<Command<mixed>>
     */
    private function nextStepFor(Process $process): Option
    {
        $segments = $this->segmentsOf($process);

        if ($process->stopping()->isOverdue()) {
            return $this->overdueStepFor($process, $segments);
        }

        if ($this->isStartLost($process)) {
            return new Some($this->neverStarted($process));
        }

        if ($segments->isRunning()) {
            return $this->timedStepFor($process);
        }

        if ($process->stopping()->isRequested()) {
            return $this->requestedStopFor($process, $segments);
        }

        $reportedUntil = now()->subSeconds(self::REPORT_SECONDS);

        if ($process->isEndedWithRun() || $segments->hasStoppedBefore($reportedUntil)) {
            return new Some($this->endOf($process, $segments));
        }

        return $this->timedStepFor($process);
    }

    /**
     * Whether the machine never took the process; the domain of the work gives a start of the journal again itself.
     */
    private function isStartLost(Process $process): bool
    {
        return ! $process->isJournalWork()
            && $process->isStartOverdue()
            && ! $this->starts->isHandedOver($process);
    }

    /**
     * The stop of a process whose end was requested and of which nothing is reported running. A command its driver
     * moved waits until its machine reported the end of each segment, as the start of one may not have reached the
     * journal.
     *
     * @param  Process  $process
     * @param  ShellCallProgress  $segments
     * @return Option<Command<mixed>>
     */
    private function requestedStopFor(Process $process, ShellCallProgress $segments): Option
    {
        if ($process->isMovedByDriver() && ! $segments->isEachStopped()) {
            return new None();
        }

        return new Some(new StopProcessCommand($process->id));
    }

    /**
     * What a process needs that did not end in the time a stop takes: a notice to its agent, once, while something of
     * it is seen running, and else its end.
     *
     * @param  Process  $process
     * @param  ShellCallProgress  $segments
     * @return Option<Command<mixed>>
     */
    private function overdueStepFor(Process $process, ShellCallProgress $segments): Option
    {
        if (! $this->machines->at($process->location())->isSeenRunning($segments->ids())) {
            return new Some(new StopProcessCommand($process->id));
        }

        if ($process->stopping()->hasFailed()) {
            return new None();
        }

        return new Some(new RecordFailedStopCommand($process->id));
    }

    /**
     * The end of a process whose start was lost on its way, such as when its worker stopped.
     */
    private function neverStarted(Process $process): FinishProcessCommand
    {
        $data = FinishProcessData::new(StartProcess::NOT_STARTED, __('core.engine.shell.start_lost'));

        return new FinishProcessCommand($process->id, $data);
    }

    /**
     * The end of a process nobody reported, with the code of the segment that stopped last and what it printed, as far as
     * the journal has that.
     */
    private function endOf(Process $process, ShellCallProgress $segments): FinishProcessCommand
    {
        $exitCode = $segments->lastExitCode()->getOrCall(Optional::create(...));

        $machine = $this->machines->at($process->location());
        $output = $machine->output()->getOrElse(__('core.engine.shell.unreported_end'));
        $data = FinishProcessData::new($exitCode, $output, $machine->usedMemory());

        return new FinishProcessCommand($process->id, $data);
    }

    /**
     * What the time the process runs requires: more time after a reply, a stop after too long without a sign of life,
     * or another review. One that waits, on purpose or by its own word, is reviewed only as often as a reply may take.
     *
     * @param  Process  $process
     * @return Option<Command<mixed>>
     */
    private function timedStepFor(Process $process): Option
    {
        $this->recordUsedSecondsOf($process);

        $idleStop = $this->idleStopFor($process);
        $stopAfter = max(1, $this->settings->numberOf(self::STOP_AFTER_MINUTES));
        $reviewEvery = max(1, $this->settings->numberOf(self::REVIEW_EVERY_MINUTES));

        return match (true) {
            $process->stopping()->isRequested(), $process->isServer(), $process->isJournalWork() => new None(),
            $process->hasNewReply() => new Some(new KeepProcessCommand($process->id)),
            $this->places->isAway($process->location()) => new None(),
            $idleStop->isDefined() => $idleStop,
            $process->review()->isUnansweredFor($stopAfter) => $this->unansweredStopFor($process),
            $process->review()->isDue($stopAfter) => new Some(new RequestProcessReviewCommand($process->id)),
            $process->isMeantToWait(), $process->isWaiting() => new None(),
            $this->isLongWithoutReview($process) => new Some(new RequestProcessReviewCommand($process->id)),
            $process->review()->isDue($reviewEvery) => $this->quietReviewFor($process, $reviewEvery),
            default => new None(),
        };
    }

    /**
     * Whether the process runs long and nobody was requested to look at it yet, as one that prints or computes goes on
     * without a review.
     */
    private function isLongWithoutReview(Process $process): bool
    {
        $review = $process->review();

        return ! $review->isRequested() && $review->isDue(self::LONG_MINUTES);
    }

    /**
     * The review of a process that is quiet; none while it prints or computes, as its agent need not look at it then.
     *
     * @param  Process  $process
     * @param  int  $minutes
     * @return Option<RequestProcessReviewCommand>
     */
    private function quietReviewFor(Process $process, int $minutes): Option
    {
        $isActive = $this->activities->activityOf($process)->isActiveWithin($minutes);

        return Option::when(! $isActive, new RequestProcessReviewCommand($process->id));
    }

    /**
     * The stop of a process whose agent did not answer the journal about it.
     *
     * @param  Process  $process
     * @return Option<StopProcessCommand>
     */
    private function unansweredStopFor(Process $process): Option
    {
        return new Some(new StopProcessCommand($process->id, StopReason::Unanswered));
    }

    /**
     * The stop of a process that did nothing for the minutes of the setting; none for any other, and while it is zero.
     *
     * @param  Process  $process
     * @return Option<StopIdleProcessCommand>
     */
    private function idleStopFor(Process $process): Option
    {
        $minutes = $this->settings->numberOf(self::STOP_IDLE_AFTER_MINUTES);

        if ($minutes < 1 || ! $this->activities->isIdleFor($process, $minutes)) {
            return new None();
        }

        return new Some(new StopIdleProcessCommand($process->id, StopIdleProcessData::new($minutes)));
    }

    /**
     * Records the processor time of a process whose launcher reads it; the waiter of a terminal reports its own.
     */
    private function recordUsedSecondsOf(Process $process): void
    {
        foreach ($this->machines->at($process->location())->usedSeconds() as $seconds) {
            $this->times->record($process->machineActorId(), [$process->id => $seconds]);
        }
    }

    /**
     * The segments of the process as they are now; one its agent started is a single segment. When its end was requested
     * in a container, the ends the stop left there are recorded first.
     */
    private function segmentsOf(Process $process): ShellCallProgress
    {
        $segments = $this->segments->segmentsOfCall($process->tool_call_id);

        if (! $process->stopping()->isRequested()) {
            return $segments;
        }

        $machine = $this->machines->at($process->location());

        foreach ($segments->withoutEnd() as $segment) {
            foreach ($machine->unreportedEndOf($segment->id) as $exitCode) {
                $data = RecordShellSegmentSignalData::new(ShellSegmentSignal::Stopped, microtime(true), $exitCode);

                $this->commands->dispatch(new RecordShellSegmentSignalCommand($segment->id, $data));
            }
        }

        return $this->segments->segmentsOfCall($process->tool_call_id);
    }
}
