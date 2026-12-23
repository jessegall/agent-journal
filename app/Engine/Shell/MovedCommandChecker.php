<?php

declare(strict_types=1);

namespace App\Engine\Shell;

use App\Engine\Bus\Command;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Drivers\Contracts\DriverRegistry;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Settings\Contracts\Settings;
use App\Engine\Shell\Commands\AskAboutProcess\AskAboutProcessCommand;
use App\Engine\Shell\Commands\FinishProcess\FinishProcessCommand;
use App\Engine\Shell\Commands\KeepProcess\KeepProcessCommand;
use App\Engine\Shell\Commands\RecordFailedStop\RecordFailedStopCommand;
use App\Engine\Shell\Commands\RecordShellSegmentSignal\RecordShellSegmentSignalCommand;
use App\Engine\Shell\Commands\StopProcess\StopProcessCommand;
use App\Engine\Shell\Contracts\ShellSegmentReader;
use App\Engine\Shell\Data\FinishProcessData;
use App\Engine\Shell\Data\RecordShellSegmentSignalData;
use App\Engine\Shell\Enums\ShellSegmentSignal;
use App\Engine\Shell\Exceptions\ProcessRefused;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\Segments\Dto\ShellCallSegments;
use Spatie\LaravelData\Optional;

/**
 * Checks the shell commands drivers moved to the background: finishes one that ended without a report, asks the agent
 * about one that runs for long, and stops it when the agent does not answer.
 */
final readonly class MovedCommandChecker
{
    /**
     * The setting for the minutes a command runs in the background before its agent is asked about it.
     */
    public const string ASK_AFTER_MINUTES = 'engine.background_command_ask_minutes';

    /**
     * The default of that setting.
     */
    public const int ASK_AFTER_MINUTES_DEFAULT = 30;

    /**
     * The setting for the minutes after which a command whose agent did not answer is stopped.
     */
    public const string STOP_AFTER_MINUTES = 'engine.background_command_stop_minutes';

    /**
     * The default of that setting.
     */
    public const int STOP_AFTER_MINUTES_DEFAULT = 60;

    /**
     * How many commands one round looks at, the oldest first.
     */
    private const int ROUND_LIMIT = 200;

    /**
     * The seconds the driver has to report the end of a command after its last segment stopped.
     */
    private const int REPORT_SECONDS = 60;

    public function __construct(
        private CommandBus $commands,
        private ShellSegmentReader $segments,
        private DriverRegistry $drivers,
        private Settings $settings,
    ) {}

    /**
     * Checks every command that runs in the background.
     */
    public function __invoke(): void
    {
        $moved = Process::query()->movedByDriver()->oldest('id')->limit(self::ROUND_LIMIT)->get();

        foreach ($moved as $process) {
            $this->check($process);
        }
    }

    /**
     * Checks the commands of a run that ended.
     */
    public function checkAllOf(string $runId): void
    {
        foreach (Process::query()->movedByDriver()->where('run_id', $runId)->get() as $process) {
            $this->check($process);
        }
    }

    /**
     * Ends the command that was asked to stop once the segment that stopped was the last of it to run.
     */
    public function checkStopOf(string $segmentId): void
    {
        foreach ($this->segments->segment($segmentId) as $segment) {
            $stopping = Process::query()->movedByDriver()
                ->whereNotNull('stop_requested_at')
                ->where('tool_call_id', $segment->callId);

            foreach ($stopping->get() as $process) {
                $this->check($process);
            }
        }
    }

    /**
     * Sends what the command needs now; one that ended in the meantime needs nothing.
     */
    private function check(Process $process): void
    {
        foreach ($this->nextStepFor($process) as $command) {
            try {
                $this->commands->dispatch($command);
            } catch (ProcessRefused) {
                return;
            }
        }
    }

    /**
     * What the command needs now: its end, or what its limit asks for.
     *
     * @param  Process  $process
     * @return Option<Command<mixed>>
     */
    private function nextStepFor(Process $process): Option
    {
        $segments = $this->segmentsOf($process);

        if ($segments->isRunning()) {
            return $this->limitStepFor($process);
        }

        if ($process->isStopRequested()) {
            return new Some(new StopProcessCommand($process->id));
        }

        $reportedUntil = now()->subSeconds(self::REPORT_SECONDS);

        if ($process->getRun()->is_ended || $segments->stoppedBefore($reportedUntil)) {
            return new Some(self::endOf($process, $segments));
        }

        return $this->limitStepFor($process);
    }

    /**
     * The end of a command whose driver did not report it, with the code of the segment that stopped last.
     */
    private static function endOf(Process $process, ShellCallSegments $segments): FinishProcessCommand
    {
        $exitCode = $segments->lastExitCode()->getOrElse(new Optional());

        return new FinishProcessCommand(
            $process->id,
            FinishProcessData::new($exitCode, __('core.engine.shell.unreported_end')),
        );
    }

    /**
     * What the limit asks for: a word to the agent when the command runs for long or could not be stopped, more time
     * when the agent answered, and the stop when it did not.
     *
     * @param  Process  $process
     * @return Option<Command<mixed>>
     */
    private function limitStepFor(Process $process): Option
    {
        $askAfter = max(1, $this->settings->numberOf(self::ASK_AFTER_MINUTES));
        $minutesLeft = max(1, $this->settings->numberOf(self::STOP_AFTER_MINUTES) - $askAfter);

        return match (true) {
            $process->hasFailedToStop() => new Some(new RecordFailedStopCommand($process->id)),
            $process->isStopRequested() => new None(),
            $process->isAnswered() => new Some(new KeepProcessCommand($process->id)),
            $process->isUnansweredFor($minutesLeft) => new Some(new StopProcessCommand($process->id)),
            $process->runsUnaskedFor($askAfter) => new Some(new AskAboutProcessCommand($process->id, $minutesLeft)),
            default => new None(),
        };
    }

    /**
     * The segments of the command as they are now. Of one that was asked to stop in a container, the ends the stop left
     * there are recorded first.
     */
    private function segmentsOf(Process $process): ShellCallSegments
    {
        $segments = $this->segments->segmentsOfCall($process->tool_call_id);

        if (! $process->isStopRequested()) {
            return $segments;
        }

        $launcher = $this->drivers->processLauncherFor($process->processDriver());

        foreach ($segments->running() as $segment) {
            foreach ($launcher->unreportedEndOf($process->actor_id, $segment->id) as $exitCode) {
                $end = RecordShellSegmentSignalData::new(ShellSegmentSignal::Stopped, microtime(true), $exitCode);

                $this->commands->dispatch(new RecordShellSegmentSignalCommand($segment->id, $end));
            }
        }

        return $this->segments->segmentsOfCall($process->tool_call_id);
    }
}
