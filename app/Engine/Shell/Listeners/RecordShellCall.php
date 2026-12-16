<?php

declare(strict_types=1);

namespace App\Engine\Shell\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Drivers\ShellCall;
use App\Engine\Sessions\DriverRunStore;
use App\Engine\Sessions\Events\HookCalled;
use App\Engine\Shell\Commands\FinishProcess\FinishProcessCommand;
use App\Engine\Shell\Data\FinishProcessData;
use App\Engine\Shell\ProcessReader;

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
    ) {}

    /**
     * Finishes the process of the request a shell tool's finish answers, with what it printed.
     */
    public function handle(HookCalled $call): void
    {
        foreach ($call->shell as $shell) {
            if ($call->isToolFinish()) {
                $this->finish($call, $shell);
            }
        }
    }

    /**
     * Finishes the process of the one request the finish answers; no exit code is taken from the output.
     */
    private function finish(HookCalled $call, ShellCall $shell): void
    {
        foreach ($this->runs->requestFor($call) as $requestId) {
            foreach ($this->processes->findByToolCall($call->runId, $requestId) as $process) {
                $data = FinishProcessData::from(['output' => $shell->output->getOrElse('')]);

                $this->commands->dispatch(new FinishProcessCommand($process->id, $data));
            }
        }
    }
}
