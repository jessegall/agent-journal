<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\ObserveNativeSubagent;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Drivers\Data\NativeSubagentData;
use App\Engine\Options\Option;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Dto\FamilyLink;
use Domain\Core\Agents\Dto\OccurrenceChange;
use Domain\Core\Agents\Models\Agent;
use Spatie\LaravelData\Optional;

#[Handles(ObserveNativeSubagentCommand::class)]
final readonly class ObserveNativeSubagentHandler extends CommandHandler
{
    /**
     * Records the report on the child it names, creating the child at its first start, or interrupts the children still
     * running in the run when there is no report, also when their host is gone.
     *
     * @param  ObserveNativeSubagentCommand  $command
     * @param  DriverRun  $run
     */
    public function handle(ObserveNativeSubagentCommand $command, DriverRun $run): void
    {
        foreach ($command->report as $report) {
            $this->observe($run, $report);

            return;
        }

        $children = Agent::query()->runningInHostRun($command->runId)->lockForUpdate()->get();

        $children->each(static fn (Agent $child) => $child->interruptNativeOccurrence());
    }

    /**
     * Records the start or stop on the child of the run's agent the report names; a stop of a child never seen and a
     * late start of a deleted one start nothing.
     *
     * @param  DriverRun  $run
     * @param  NativeSubagentData  $report
     */
    private function observe(DriverRun $run, NativeSubagentData $report): void
    {
        $change = OccurrenceChange::of($report);

        foreach (Agent::query()->forActorId($run->actor_id)->lockForUpdate()->option() as $host) {
            foreach (Agent::query()->nativeChildOf($host, $report->key)->lockForUpdate()->option() as $child) {
                $child->recordNativeReport($run, $change);

                return;
            }

            if (! $run->is_ended && self::startsNewChild($host, $report, $change)) {
                $this->start($host, $run, $report);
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
     * Creates the child the report starts under its host.
     */
    private function start(Agent $host, DriverRun $run, NativeSubagentData $report): void
    {
        $child = Agent::create($host->account, $this->settingsOf($host, $report));

        $child->linkTo($host, FamilyLink::native($run, $report));

        $child->addNativeOccurrence($host, $run, OccurrenceChange::of($report));
    }

    /**
     * What the child is there for, the model that was requested for it when its driver has that, and else the model,
     * with the driver and effort of its host, whose driver started it.
     */
    private function settingsOf(Agent $host, NativeSubagentData $report): CreateAgentData
    {
        $role = $report->name->getOrElse(Optional::create());

        $model = $report->model
            ->flatMap(static fn (string $key): Option => Option::fromValue($host->model::tryFrom($key)))
            ->getOrElse($host->model);

        return CreateAgentData::new($host->driver, $model->key(), $host->effort->key(), role: $role);
    }
}
