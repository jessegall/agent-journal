<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\ObserveNativeSubagent;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Drivers\Data\NativeSubagentData;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\States\Commands\PushRootStates\PushRootStatesCommand;
use Domain\Core\Actors\ActorsApi;
use Domain\Core\Agents\Commands\Concerns\CreatesAgents;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Dto\FamilyLink;
use Domain\Core\Agents\Dto\OccurrenceChange;
use Domain\Core\Agents\Models\Agent;
use Generator;

#[Handles(ObserveNativeSubagentCommand::class)]
final readonly class ObserveNativeSubagentHandler extends CommandHandler
{
    use CreatesAgents;

    /**
     * The most children one command interrupts.
     */
    private const int INTERRUPTED_LIMIT = 50;

    public function __construct(private ActorsApi $actors) {}

    /**
     * Records the report on the child it names, creating the child at its first start, or interrupts the children still
     * running in the run when there is no report, also when their host is gone.
     *
     * @param  ObserveNativeSubagentCommand  $command
     * @param  DriverRun  $run
     * @return Generator<int, PushRootStatesCommand|ObserveNativeSubagentCommand, mixed, void>
     */
    public function handle(ObserveNativeSubagentCommand $command, DriverRun $run): Generator
    {
        foreach ($command->report as $report) {
            yield from $this->observe($run, $report);

            return;
        }

        yield from $this->interruptRunningIn($command->runId);
    }

    /**
     * Records the start or stop on the child of the run's agent the report names; a stop of a child never seen and a
     * late start of a deleted one start nothing.
     *
     * @param  DriverRun  $run
     * @param  NativeSubagentData  $report
     * @return Generator<int, PushRootStatesCommand, mixed, void>
     */
    private function observe(DriverRun $run, NativeSubagentData $report): Generator
    {
        $change = OccurrenceChange::of($report);

        foreach (Agent::query()->forActorId($run->actor_id)->lockForUpdate()->option() as $host) {
            foreach (Agent::query()->nativeChildOf($host, $report->key)->lockForUpdate()->option() as $child) {
                $child->recordNativeReport($run, $change);

                return;
            }

            if (! $run->is_ended && self::startsNewChild($host, $report, $change)) {
                yield $this->start($host, $run, $report);
            }
        }
    }

    /**
     * Whether the report is the start of a child the host never had, also not one that was deleted.
     */
    private static function startsNewChild(Agent $host, NativeSubagentData $report, OccurrenceChange $change): bool
    {
        return $report->started && ! $host->hasDeletedNativeChildren($change->sessionDigest, $change->occurrence);
    }

    /**
     * Creates the child the report starts under its host, and gives the command that pushes its root states.
     */
    private function start(Agent $host, DriverRun $run, NativeSubagentData $report): PushRootStatesCommand
    {
        $settings = $this->settingsOf($host, $report);
        $child = $this->createNamedAgent($this->actors, $this->actors->create(), $host->account, $settings);
        $hostActor = $this->actors->findOrFail($host->actor_id);

        $child->linkTo($host, FamilyLink::native($run, $report));

        $child->addNativeOccurrence($hostActor, $run, OccurrenceChange::of($report));

        return new PushRootStatesCommand($child->actor_id);
    }

    /**
     * Marks the children still running in the run as interrupted, and goes on in a next command after a full page.
     *
     * @param  string  $runId
     * @return Generator<int, ObserveNativeSubagentCommand, mixed, void>
     */
    private function interruptRunningIn(string $runId): Generator
    {
        $children = Agent::query()
            ->runningInHostRun($runId)
            ->newestNumberFirst()
            ->limit(self::INTERRUPTED_LIMIT)
            ->lockForUpdate()
            ->get();

        $children->each(static fn (Agent $child) => $child->interruptNativeOccurrence());

        if ($children->count() === self::INTERRUPTED_LIMIT) {
            yield new ObserveNativeSubagentCommand($runId);
        }
    }

    /**
     * The child's name, the type of child its driver reported, and the driver, model and effort of its host, whose
     * program started it.
     */
    private function settingsOf(Agent $host, NativeSubagentData $report): CreateAgentData
    {
        $settings = [
            'driver' => $host->driver::key(),
            'model' => $host->model->key(),
            'effort' => $host->effort->key(),
        ];

        foreach ($report->name as $name) {
            $settings['name'] = $name;
        }

        return CreateAgentData::from($settings);
    }
}
