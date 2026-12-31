<?php

declare(strict_types=1);

namespace Domain\Metrics\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\UserActorType;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Metrics\Commands\MoveMetricsOfProject\MoveMetricsOfProjectCommand;
use Domain\Metrics\Exceptions\MetricRefused;
use Domain\Metrics\Models\Metric;
use Domain\Projects\Contracts\ProjectRecords;
use Override;

/**
 * The metrics of a project, which a user moves elsewhere before the project is deleted.
 */
final readonly class ProjectMetricMover implements ProjectRecords
{
    public function __construct(
        private UserActorType $users,
        private CommandBus $commands,
        private MetricProjectFinder $projects,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function questionFor(string $projectId): Option
    {
        $count = Metric::query()->forProject($projectId)->count();

        return Option::when($count > 0, static fn (): string => trans_choice('metrics.project_records.question', $count));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function leave(string $projectId, Option $destination, Actor $actor): void
    {
        $count = Metric::query()->forProject($projectId)->count();

        if ($count === 0) {
            return;
        }

        if ($destination->isEmpty() || ! $this->users->includes($actor)) {
            throw MetricRefused::projectInUse($count);
        }

        $destinationId = $this->destinationFrom($projectId, $destination);
        $taken = Metric::takenNamesIn($destinationId);

        foreach (Metric::query()->forProject($projectId)->withNameKeys($taken)->limit(1)->option() as $clash) {
            throw MetricRefused::because('name_taken_there', ['name' => $clash->name]);
        }

        $this->commands->dispatch(new MoveMetricsOfProjectCommand($projectId, $destinationId));
    }

    /**
     * The id of the project the metrics go to, none for metrics that stay without one; refused for the one they leave.
     *
     * @param  string  $projectId
     * @param  Option<string>  $destination
     * @return Option<string>
     */
    private function destinationFrom(string $projectId, Option $destination = new None()): Option
    {
        $destinationId = $destination->flatMap($this->projects->chosen(...));

        if ($destinationId->select($projectId)->isDefined()) {
            throw MetricRefused::because('unknown_project', ['project' => $projectId]);
        }

        return $destinationId;
    }
}
