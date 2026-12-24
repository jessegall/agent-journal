<?php

declare(strict_types=1);

namespace App\Engine\Shell\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Sessions\Events\DriverRunEnded;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Shell\Commands\StopProcess\StopProcessCommand;
use App\Engine\Shell\Enums\StopReason;
use App\Engine\Shell\Exceptions\ProcessRefused;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\ProcessSupervisor;
use App\Engine\Shell\UnreportedShellCallFinisher;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Releases the running slots and cancels queued work when its terminal run ends.
 */
final readonly class StopProcessesOfEndedRun
{
    public function __construct(
        private CommandBus $commands,
        private UnreportedShellCallFinisher $unreported,
        private ProcessSupervisor $supervisor,
    ) {}

    /**
     * Stops what ends with the run, queued work first so ending the running work cannot start it, and finishes the shell
     * calls whose end a killed driver never reported and the commands in its background of which nothing runs.
     */
    public function handle(DriverRunEnded $ended): void
    {
        foreach ($this->endedProcessesOf($ended) as $process) {
            if ($process->worksInAgentContainer()) {
                continue;
            }

            try {
                $this->commands->dispatch(new StopProcessCommand($process->id, StopReason::RunEnded));
            } catch (ProcessRefused) {
                continue;
            }
        }

        $this->unreported->finishAllOf($ended->runId);

        $this->supervisor->superviseAllOf($ended->runId);
    }

    /**
     * The background work that ends with the run; of a run that lasts as long as its work also what earlier runs in the
     * same period of work left. The work of a native child goes on after the child, until the run of its driver ends.
     *
     * @param  DriverRunEnded  $ended
     * @return Collection<int, Process>
     */
    private function endedProcessesOf(DriverRunEnded $ended): Collection
    {
        $run = DriverRun::query()->findOrFail($ended->runId);

        if ($run->isObserved()) {
            return new Collection();
        }

        $pending = Process::query()->pendingInBackground()->oldest('status');

        foreach ($run->work_scope_id->filter($run->spansItsWork(...)) as $workScopeId) {
            return $pending->where(self::limitToRunOrScope(?, $run->id, $workScopeId))->get();
        }

        return $pending->inHostRun($run->id)->get();
    }

    /**
     * Limits the processes to those of the run, and those of the period of work it ended.
     *
     * @param  Builder<Process>  $query
     * @param  string  $runId
     * @param  string  $workScopeId
     */
    private static function limitToRunOrScope(Builder $query, string $runId, string $workScopeId): void
    {
        $query->inHostRun($runId)
            ->orWhere(static fn (Builder $earlier): Builder => $earlier->inWorkScope($workScopeId));
    }
}
