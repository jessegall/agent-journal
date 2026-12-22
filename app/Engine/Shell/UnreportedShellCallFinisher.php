<?php

declare(strict_types=1);

namespace App\Engine\Shell;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Shell\Commands\FinishProcess\FinishProcessCommand;
use App\Engine\Shell\Data\FinishProcessData;
use App\Engine\Shell\Models\Process;

/**
 * Finishes the shell calls of a run that are still running once nothing of it can run any more: ones whose end the
 * driver never reported.
 */
final readonly class UnreportedShellCallFinisher
{
    public function __construct(private CommandBus $commands) {}

    /**
     * Finishes the run's shell calls still running in the foreground, each saying its end was not reported.
     */
    public function finishAllOf(string $runId): void
    {
        foreach (Process::query()->runningInForegroundOf($runId)->pluck('id') as $processId) {
            $data = FinishProcessData::new(output: __('core.engine.shell.unreported_end'));

            $this->commands->dispatch(new FinishProcessCommand((string) $processId, $data));
        }
    }
}
