<?php

declare(strict_types=1);

namespace Domain\Metrics\Tests\Support;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Mcp\JournalServer;
use Domain\Metrics\Mcp\Tools\StoreMetricTool;
use Domain\Metrics\Models\Metric;
use Domain\Metrics\Models\MetricPoint;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Contracts\WorkingProjectReader;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Resources\ProjectResource;
use Illuminate\Database\Eloquent\Collection;

/**
 * Saves numbers as an agent does, in the project it works in.
 */
trait SeedsMetrics
{
    /**
     * A new project the agent works in.
     */
    private function workInProject(string $name = 'Webshop'): ProjectResource
    {
        $project = $this->dispatch(new CreateProjectCommand(CreateProjectData::new($name)));

        $this->workIn(new Some($project->id));

        return $project;
    }

    /**
     * Lets every agent work in the project, or in none.
     *
     * @param  Option<string>  $projectId
     */
    private function workIn(Option $projectId): void
    {
        $working = $this->createStub(WorkingProjectReader::class);

        $working->method('projectOf')->willReturn($projectId);

        $this->app->instance(WorkingProjectReader::class, $working);
    }

    /**
     * @param  array<string, mixed>  $arguments
     */
    private function store(array $arguments): void
    {
        JournalServer::tool(StoreMetricTool::class, $arguments)->assertHasNoErrors();
    }

    private function metric(string $name): Metric
    {
        return Metric::query()->where('name', $name)->sole();
    }

    /**
     * The numbers of the metric, the oldest first.
     *
     * @return Collection<int, MetricPoint>
     */
    private function pointsOf(Metric $metric): Collection
    {
        return $metric->points()->orderBy('at')->orderBy('id')->get();
    }
}
