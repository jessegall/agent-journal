<?php

declare(strict_types=1);

namespace Domain\Metrics\Support;

use App\Engine\Options\Option;
use Domain\Metrics\Models\Metric;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Projects\Dto\ProjectName;
use Domain\Projects\ProjectFilters;
use Domain\Projects\ProjectNames;
use Illuminate\Database\Eloquent\Collection;

/**
 * Reads the names of the projects metrics are kept with, those of a group of metrics in one read.
 */
final readonly class MetricProjectNames
{
    public function __construct(private ProjectsApi $projects) {}

    /**
     * Supplies each metric with the name of its project, also when it has none.
     *
     * @param  Collection<int, Metric>  $metrics
     */
    public function load(Collection $metrics): void
    {
        $ids = $metrics->flatMap(static fn (Metric $metric): array => [...$metric->project_id])->unique()->values()->all();
        $projects = $this->projects->findMany(ProjectFilters::all()->only($ids), new ProjectNames());
        $names = $projects->map(static fn (ProjectName $project): string => $project->name);

        foreach ($metrics as $metric) {
            $name = $metric->project_id->flatMap(static fn (string $id): Option => Option::fromValue($names->get($id)));

            $metric->withProjectName($name);
        }
    }
}
