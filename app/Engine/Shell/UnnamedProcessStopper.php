<?php

declare(strict_types=1);

namespace App\Engine\Shell;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Shell\Commands\StopProcess\StopProcessCommand;
use App\Engine\Shell\Contracts\ShellSegmentReader;
use App\Engine\Shell\Enums\ProcessSource;
use App\Engine\Shell\Enums\StopReason;
use App\Engine\Shell\Exceptions\ProcessRefused;
use App\Engine\Shell\Models\Process;
use Illuminate\Support\Carbon;

/**
 * Stops the background processes that a machine does not name among those that still run on it.
 */
final readonly class UnnamedProcessStopper
{
    public function __construct(private CommandBus $commands, private ShellSegmentReader $segments) {}

    /**
     * Stops those of the runs that began before the moment, are not named and do not wait to reach the machine.
     *
     * @param  list<string>  $hostRunIds  the runs the machine looked at
     * @param  list<string>  $aliveIds  the processes and parts of commands that run there
     * @param  list<string>  $waitingIds  the processes whose start has not reached the machine
     * @param  Carbon  $before
     */
    public function stop(array $hostRunIds, array $aliveIds, array $waitingIds, Carbon $before): void
    {
        $named = array_fill_keys([...$aliveIds, ...$waitingIds], true);

        foreach (Process::query()->runningBefore($hostRunIds, $before)->get() as $process) {
            if (isset($named[$process->id]) || ! $this->isGone($process, $named) || $process->worksInAgentContainer()) {
                continue;
            }

            try {
                $this->commands->dispatch(new StopProcessCommand($process->id, StopReason::EndedWhileAway));
            } catch (ProcessRefused $refused) {
                report($refused);
            }
        }
    }

    /**
     * Whether a list without the process says that it ended. A command its driver moved shows only by its parts, so one
     * without a running part may run unseen.
     *
     * @param  Process  $process
     * @param  array<string, bool>  $named
     * @return bool
     */
    private function isGone(Process $process, array $named): bool
    {
        if ($process->source->isNot(ProcessSource::Moved)) {
            return true;
        }

        $progress = $this->segments->segmentsOfCall($process->tool_call_id);

        if (array_any($progress->ids(), static fn (string $id): bool => isset($named[$id]))) {
            return false;
        }

        return $progress->running() !== [];
    }
}
