<?php

declare(strict_types=1);

namespace App\Engine\Shell;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\ModelQuery;
use App\Engine\Shell\Commands\FinishShellCall\FinishShellCallCommand;
use App\Engine\Shell\Data\FinishProcessData;
use App\Engine\Shell\Models\Process;

/**
 * Finishes the shell calls of a run that are still running once nothing of them can run any more: ones whose end the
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
        $this->finish(Process::query()->runningInForegroundOf($runId), __('core.engine.shell.unreported_end'));
    }

    /**
     * Finishes the shell calls the driver refused to run, each saying that it never ran.
     *
     * @param  string  $runId
     * @param  list<string>  $driverCallIds
     */
    public function finishRefused(string $runId, array $driverCallIds): void
    {
        if ($driverCallIds === []) {
            return;
        }

        $refused = Process::query()->runningInForegroundOf($runId)->forDriverCalls($runId, $driverCallIds);

        $this->finish($refused, __('core.engine.shell.refused_call'));
    }

    /**
     * Finishes the processes, each with the output.
     *
     * @param  ModelQuery<Process>  $processes
     * @param  string  $output
     */
    private function finish(ModelQuery $processes, string $output): void
    {
        foreach ($processes->pluck('id') as $processId) {
            $data = FinishProcessData::new(output: $output);

            $this->commands->dispatch(new FinishShellCallCommand((string) $processId, $data));
        }
    }
}
