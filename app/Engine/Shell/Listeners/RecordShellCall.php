<?php

declare(strict_types=1);

namespace App\Engine\Shell\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Drivers\ShellCall;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\Events\HookCalled;
use App\Engine\Shell\Commands\FinishProcess\FinishProcessCommand;
use App\Engine\Shell\Commands\MoveProcessToBackground\MoveProcessToBackgroundCommand;
use App\Engine\Shell\Contracts\ProcessReader;
use App\Engine\Shell\Data\FinishProcessData;
use App\Engine\Shell\Dto\BackgroundEnd;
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
    ) {}

    /**
     * Finishes the process of the request a shell tool's finish answers, with what it printed. A turn stops only once
     * its tools are done, and a session ends with them, so a shell call left then is one whose end the driver never
     * reported.
     */
    public function handle(HookCalled $call): void
    {
        if ($call->isStop() || $call->isSessionEnd()) {
            $this->unreported->finishAllOf($call->runId);

            return;
        }

        foreach ($call->backgroundEnds as $end) {
            $this->finishBackground($call->runId, $end);
        }

        foreach ($call->shell as $shell) {
            if ($call->isToolFinish()) {
                $this->finish($call, $shell);
            }
        }
    }

    /**
     * Finishes the process of the one request the finish answers; no exit code is taken from the output. A command its
     * driver moved to the background goes on as background work instead, named by its command.
     */
    private function finish(HookCalled $call, ShellCall $shell): void
    {
        foreach ($this->runs->requestFor($call) as $requestId) {
            foreach ($this->processes->findByToolCall($call->runId, $requestId) as $process) {
                $this->commands->dispatch($call->isMovedToBackground
                    ? new MoveProcessToBackgroundCommand($process->id)
                    : new FinishProcessCommand($process->id, FinishProcessData::new(output: $shell->output)));
            }
        }
    }

    /**
     * Finishes the command the driver moved to the background once it reports its end, with the code it ended with.
     */
    private function finishBackground(string $runId, BackgroundEnd $end): void
    {
        foreach (Process::query()->movedToBackgroundBy($runId, $end->driverCallId)->pluck('id') as $processId) {
            $data = FinishProcessData::new(exitCode: $end->exitCode->getOrElse(new Optional()), output: $end->summary);

            $this->commands->dispatch(new FinishProcessCommand((string) $processId, $data));
        }
    }
}
