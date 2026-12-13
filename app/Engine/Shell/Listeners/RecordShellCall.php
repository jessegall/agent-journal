<?php

declare(strict_types=1);

namespace App\Engine\Shell\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Drivers\ShellCall;
use App\Engine\Sessions\Events\HookCalled;
use App\Engine\Shell\Commands\CreateProcess\CreateProcessCommand;
use App\Engine\Shell\Commands\FinishProcess\FinishProcessCommand;
use App\Engine\Shell\Data\FinishProcessData;
use App\Engine\Shell\ProcessReader;
use App\Engine\States\Enums\HookType;

/**
 * Records each shell command a run's hooks report: the hook before it creates the process, the one after finishes it.
 */
final readonly class RecordShellCall
{
    public function __construct(private CommandBus $commands, private ProcessReader $processes) {}

    /**
     * Records the shell calls of a hook, creating a process before a tool runs and finishing it afterwards.
     */
    public function handle(HookCalled $call): void
    {
        $hookType = HookType::tryFrom($call->event);

        foreach ($call->shell as $shell) {
            match ($hookType) {
                HookType::ToolRequested => $this->create($call, $shell),
                HookType::ToolFinished => $this->finish($call, $shell),
                default => null,
            };
        }
    }

    /**
     * Creates the process of the shell call.
     */
    private function create(HookCalled $call, ShellCall $shell): void
    {
        $this->commands->dispatch(new CreateProcessCommand($call->actorId, $call->runId, $shell));
    }

    /**
     * Finishes the processes of the shell call.
     */
    private function finish(HookCalled $call, ShellCall $shell): void
    {
        foreach ($this->processes->findByToolCall($call->runId, $shell->toolCallId) as $process) {
            $data = FinishProcessData::from(['output' => $shell->output->getOrElse('')]);

            $this->commands->dispatch(new FinishProcessCommand($process->id, $data));
        }
    }
}
