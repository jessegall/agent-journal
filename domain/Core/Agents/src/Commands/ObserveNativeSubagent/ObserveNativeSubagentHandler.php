<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\ObserveNativeSubagent;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Domains\Ids;
use App\Engine\Drivers\Data\NativeSubagentData;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Dto\FamilyLink;
use Domain\Core\Agents\Dto\OccurrenceChange;
use Domain\Core\Agents\Jobs\RecordNativeSubagentTurn;
use Domain\Core\Agents\Models\Agent;
use Generator;
use Spatie\LaravelData\Optional;

#[Handles(ObserveNativeSubagentCommand::class)]
final readonly class ObserveNativeSubagentHandler extends CommandHandler
{
    public function __construct(private DriverRunStore $runs) {}

    /**
     * Records the report on the child it names, creating the child at its first start. Without a report the run ended,
     * which interrupts the children still running in its driver, also when their host is gone; the end of a native
     * child's own run stops nothing, as the driver goes on with the children it started.
     *
     * @param  ObserveNativeSubagentCommand  $command
     * @param  DriverRun  $run
     * @return Generator<int, RecordNativeSubagentTurn>
     */
    public function handle(ObserveNativeSubagentCommand $command, DriverRun $run): Generator
    {
        foreach ($command->report as $report) {
            yield from $this->observe($run, $report);

            return;
        }

        if ($run->isObserved()) {
            return;
        }

        $runIds = $this->runs->findMany(DriverRunFilters::inHostRun($command->runId), new Ids());
        $children = Agent::query()->runningInRuns($runIds)->lockForUpdate()->get();

        foreach ($children as $child) {
            $occurrence = $child->interruptNativeOccurrence();

            yield RecordNativeSubagentTurn::forOccurrence($child, $occurrence);
        }
    }

    /**
     * Records the start or stop on the child the report names, whichever agent of the driver is known to have started
     * it; a stop of a child never seen and a late start of a deleted one start nothing.
     *
     * @param  DriverRun  $run
     * @param  NativeSubagentData  $report
     * @return Generator<int, RecordNativeSubagentTurn>
     */
    private function observe(DriverRun $run, NativeSubagentData $report): Generator
    {
        $change = OccurrenceChange::of($report);

        foreach (Agent::query()->forActorId($run->actor_id)->lockForUpdate()->option() as $host) {
            foreach (Agent::query()->withNativeKey($report->key)->lockForUpdate()->option() as $child) {
                foreach ($child->recordNativeReport($run, $change) as $occurrence) {
                    if (! $occurrence->isRunning()) {
                        yield RecordNativeSubagentTurn::forOccurrence($child, $occurrence);
                    }
                }

                return;
            }

            if (! $run->is_ended && self::startsNewChild($host, $report, $change)) {
                yield $this->start($host, $run, $report, $change);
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
     * Creates the child the report starts under its host, for the same user.
     */
    private function start(
        Agent $host,
        DriverRun $run,
        NativeSubagentData $report,
        OccurrenceChange $change,
    ): RecordNativeSubagentTurn {
        $child = Agent::create($host->account, $this->settingsOf($host, $report), $host->owner_actor_id);

        $child->linkTo($host, FamilyLink::native($run, $report));

        $occurrence = $child->addNativeOccurrence($host, $run, $change);

        return RecordNativeSubagentTurn::forOccurrence($child, $occurrence);
    }

    /**
     * What the child is there for, the model that was requested for it when its driver has that, and else the model,
     * with the effort of its host. It stands on the driver that says its host's program started it.
     */
    private function settingsOf(Agent $host, NativeSubagentData $report): CreateAgentData
    {
        $provider = $host->account->provider;
        $role = $report->name->getOrElse(Optional::create());

        $model = $report->model
            ->flatMap($provider->findModel(...))
            ->getOrElse($host->model);

        $driver = $provider->nativeDriver();

        return CreateAgentData::new($driver, $model->key(), $host->effort->key(), role: $role);
    }
}
