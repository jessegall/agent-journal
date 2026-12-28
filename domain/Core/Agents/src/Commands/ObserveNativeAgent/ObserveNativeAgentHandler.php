<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\ObserveNativeAgent;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Ids;
use App\Engine\Drivers\Subagents\NativeSubagentData;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Core\Agents\Commands\StartAgent\StartAgentCommand;
use Domain\Core\Agents\Dto\ObservedInRun;
use Domain\Core\Agents\Dto\OccurrenceChange;
use Domain\Core\Agents\Dto\StartedAgent;
use Domain\Core\Agents\Jobs\RecordNativeAgentTurn;
use Domain\Core\Agents\Models\Agent;
use Generator;

#[Handles(ObserveNativeAgentCommand::class)]
final readonly class ObserveNativeAgentHandler extends CommandHandler
{
    public function __construct(
        private DriverRunStore $runs,
        private CommandBus $commands,
        private CurrentActor $current,
    ) {}

    /**
     * Records the report on the child it names, creating the child at its first start. Without a report the run ended,
     * which interrupts the children still running in its driver, also when their host is gone; the end of a native
     * child's own run stops nothing, as the driver goes on with the children it started.
     *
     * @param  ObserveNativeAgentCommand  $command
     * @param  DriverRun  $run
     * @return Generator<int, RecordNativeAgentTurn>
     */
    public function handle(ObserveNativeAgentCommand $command, DriverRun $run): Generator
    {
        foreach ($command->report as $report) {
            yield from $this->observe($run, $report);

            return;
        }

        if ($run->isObserved()) {
            return;
        }

        $runIds = $this->runs->findMany(DriverRunFilters::inHostRun($command->runId), new Ids());
        $children = Agent::query()->runningInRuns($runIds)->get();

        foreach ($children as $child) {
            $occurrence = $child->interruptNativeOccurrence();

            yield RecordNativeAgentTurn::forOccurrence($child, $occurrence);
        }
    }

    /**
     * Records the start or stop on the child the report names, whichever agent of the driver is known to have started
     * it; a stop of a child never seen and a late start of a deleted one start nothing.
     *
     * @param  DriverRun  $run
     * @param  NativeSubagentData  $report
     * @return Generator<int, RecordNativeAgentTurn>
     */
    private function observe(DriverRun $run, NativeSubagentData $report): Generator
    {
        $change = OccurrenceChange::of($report);

        foreach (Agent::query()->forActorId($run->actor_id)->option() as $host) {
            foreach (Agent::query()->withNativeKey($report->key)->option() as $child) {
                foreach ($child->recordNativeReport($run, $change) as $occurrence) {
                    if (! $occurrence->isRunning()) {
                        yield RecordNativeAgentTurn::forOccurrence($child, $occurrence);
                    }
                }

                return;
            }

            if (! $run->is_ended && self::startsNewChild($host, $report, $change)) {
                $this->start($host, $run, $report, $change);
            }
        }
    }

    /**
     * Whether the report is the start of a child the host never had, also not one that was deleted.
     */
    private static function startsNewChild(Agent $host, NativeSubagentData $report, OccurrenceChange $change): bool
    {
        return $report->isStarted && ! $host->hasDeletedNativeChildren($change->sessionDigest, $change->occurrence);
    }

    /**
     * Registers the child the report starts under its host.
     */
    private function start(Agent $host, DriverRun $run, NativeSubagentData $report, OccurrenceChange $change): void
    {
        $start = new StartAgentCommand(new ObservedInRun($host->id, $run, $change), $report);

        $this->current->actingAs($host->actor_id, fn (): StartedAgent => $this->commands->dispatch($start));
    }
}
