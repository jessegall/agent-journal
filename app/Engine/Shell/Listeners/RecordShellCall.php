<?php

declare(strict_types=1);

namespace App\Engine\Shell\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\ModelQuery;
use App\Engine\Drivers\ShellCall;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\Events\HookCalled;
use App\Engine\Shell\Commands\CreateNativeProcess\CreateNativeProcessCommand;
use App\Engine\Shell\Commands\FinishShellCall\FinishShellCallCommand;
use App\Engine\Shell\Commands\MoveProcessToBackground\MoveProcessToBackgroundCommand;
use App\Engine\Shell\Commands\StopProcess\StopProcessCommand;
use App\Engine\Shell\Contracts\ProcessReader;
use App\Engine\Shell\Contracts\ShellSegmentReader;
use App\Engine\Shell\Data\FinishProcessData;
use App\Engine\Shell\Dto\BackgroundEnd;
use App\Engine\Shell\Enums\StopReason;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\UnreportedShellCallFinisher;
use Spatie\LaravelData\Optional;

/**
 * Finishes the process of a shell command a run's hooks report done: the one process of the request the finish answers,
 * and none when that request is not certain.
 */
final readonly class RecordShellCall
{
    public function __construct(
        private CommandBus $commands,
        private ProcessReader $processes,
        private DriverRunStore $runs,
        private UnreportedShellCallFinisher $unreported,
        private ShellSegmentReader $segments,
    ) {}

    /**
     * Finishes the process of the request a shell tool's finish answers, with what it printed. A turn stops only once
     * its tools are done, and a session ends with them, so a shell call left then is one whose end the driver never
     * reported. A call that was refused never ran, and no finish answers it.
     */
    public function handle(HookCalled $call): void
    {
        if ($call->isStop() || $call->isSessionEnd()) {
            $this->unreported->finishAllOf($call->runId);

            return;
        }

        $this->unreported->finishRefused($call->runId, $call->refusedCallIds);

        foreach ($call->backgroundEnds as $end) {
            $this->finishBackground($call->runId, $end);
        }

        foreach ($call->stoppedBackgroundId as $backgroundId) {
            $this->stopAsAsked(Process::query()->movedToBackgroundAs($call->runId, $backgroundId));
        }

        foreach ($call->shell as $shell) {
            if ($call->isToolFinish()) {
                $this->finish($call, $shell);
            }
        }
    }

    /**
     * Finishes the process of the one request the finish answers, without an exit code, unless it has ended already. A
     * command its driver moved to the background goes on as background work instead, named by its command; that of a
     * native child gets its process only then.
     */
    private function finish(HookCalled $call, ShellCall $shell): void
    {
        foreach ($this->runs->requestFor($call) as $requestId) {
            if ($call->isNativeTool && $call->isMovedToBackground) {
                $this->commands->dispatch(new CreateNativeProcessCommand($call->runId, $requestId));

                return;
            }

            $process = $this->processes->findByToolCall($call->runId, $requestId);

            foreach ($process->filter(static fn (Process $found): bool => $found->isRunning()) as $running) {
                if ($call->isMovedToBackground) {
                    $command = new MoveProcessToBackgroundCommand($running->id);
                } else {
                    $command = new FinishShellCallCommand($running->id, FinishProcessData::new(output: $shell->output));
                }

                $this->commands->dispatch($command);
            }
        }
    }

    /**
     * Finishes the command the driver moved to the background once it reports its end, with the code it ended with. One
     * the driver stopped is stopped here too, as programs it started may still run.
     */
    private function finishBackground(string $runId, BackgroundEnd $end): void
    {
        $moved = Process::query()->movedToBackgroundBy($runId, $end->driverCallId);

        if ($end->isStopped) {
            $this->stopAll($moved->clone(), $end->output);
        }

        foreach ($moved->whereNull('stop_requested_at')->pluck('id') as $processId) {
            $data = FinishProcessData::new($end->exitCode->getOrCall(Optional::create(...)), $end->shownOutput());

            $this->commands->dispatch(new FinishShellCallCommand((string) $processId, $data));
        }
    }

    /**
     * Stops the commands the agent stopped with its own driver, and keeps that it asked for this.
     *
     * @param  ModelQuery<Process>  $processes
     */
    private function stopAsAsked(ModelQuery $processes): void
    {
        foreach ($processes->get() as $process) {
            $this->commands->dispatch(new StopProcessCommand($process->id, StopReason::Driver, isAskedByAgent: true));
        }
    }

    /**
     * Stops the commands of which a segment is known, so what their driver left of them ends.
     *
     * @param  ModelQuery<Process>  $processes
     * @param  Option<string>  $output  what they printed
     */
    private function stopAll(ModelQuery $processes, Option $output = new None()): void
    {
        foreach ($processes->get() as $process) {
            if ($this->segments->segmentsOfCall($process->tool_call_id)->ids() !== []) {
                $this->commands->dispatch(new StopProcessCommand($process->id, StopReason::Driver, $output));
            }
        }
    }
}
