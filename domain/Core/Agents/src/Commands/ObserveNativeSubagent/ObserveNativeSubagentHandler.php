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
use Domain\Core\Agents\Models\NativeOccurrence;
use Generator;

#[Handles(ObserveNativeSubagentCommand::class)]
final readonly class ObserveNativeSubagentHandler extends CommandHandler
{
    use CreatesAgents;

    public function __construct(private ActorsApi $actors) {}

    /**
     * Records the report on the child it names, creating the child at its first start, or interrupts the children still
     * running in the run when there is no report.
     *
     * @param  ObserveNativeSubagentCommand  $command
     * @param  DriverRun  $run
     * @return Generator<int, PushRootStatesCommand, mixed, void>
     */
    public function handle(ObserveNativeSubagentCommand $command, DriverRun $run): Generator
    {
        $hosts = Agent::query()->forActorId($run->actor_id)->lockForUpdate()->get();

        foreach ($hosts as $host) {
            foreach ($command->report as $report) {
                yield from $this->observe($host, $run, $report);

                return;
            }

            $this->interruptRunningIn($run);
        }
    }

    /**
     * Records the start or stop on the child the report names; a stop of a child never seen starts nothing.
     *
     * @param  Agent  $host
     * @param  DriverRun  $run
     * @param  NativeSubagentData  $report
     * @return Generator<int, PushRootStatesCommand, mixed, void>
     */
    private function observe(Agent $host, DriverRun $run, NativeSubagentData $report): Generator
    {
        $change = OccurrenceChange::of($report);
        $known = Agent::query()->nativeChildOf($host, $report->key)->lockForUpdate()->option();

        foreach ($known as $child) {
            $this->recordOnKnownChild($child, $run, $report->occurrence, $change);

            return;
        }

        if ($report->started && ! $run->is_ended) {
            $child = $this->createAgentWithActor($this->actors, $host->account, $this->settingsOf($host, $report));

            $child->linkTo($host, FamilyLink::native($run, $report));

            $childActor = $this->actors->findOrFail($child->actor_id);
            $hostActor = $this->actors->findOrFail($host->actor_id);

            NativeOccurrence::create($child, $childActor, $hostActor, $run, $change);

            yield new PushRootStatesCommand($child->actor_id);
        }
    }

    /**
     * Records the report on the entry of the child's run with the identity.
     */
    private function recordOnKnownChild(
        Agent $child,
        DriverRun $run,
        string $occurrence,
        OccurrenceChange $change,
    ): void {
        $entry = NativeOccurrence::query()->forChild($child, $occurrence)->lockForUpdate()->firstOrFail();

        $entry->recordReport($child, $run, $change);
    }

    /**
     * Marks every child still running in the run as interrupted.
     */
    private function interruptRunningIn(DriverRun $run): void
    {
        $entries = NativeOccurrence::query()->runningIn($run->id)->lockForUpdate()->get();
        $childActorIds = array_values($entries->map(self::childActorIdOf(...))->all());
        $children = Agent::query()->forActorIds($childActorIds)->get();

        foreach ($entries as $entry) {
            $entry->interrupt($children->firstOrFail('actor_id', $entry->child_actor_id));
        }
    }

    /**
     * The actor of the child the entry is about.
     */
    private static function childActorIdOf(NativeOccurrence $entry): string
    {
        return $entry->child_actor_id;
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
