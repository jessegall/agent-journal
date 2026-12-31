<?php

declare(strict_types=1);

namespace Domain\Metrics\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use Domain\Metrics\Exceptions\MetricRefused;
use Domain\Metrics\Models\Metric;

/**
 * Finds the metric an agent names: by its reference, or by its name in a project.
 */
final readonly class MetricFinder
{
    /**
     * How a reference to a metric starts.
     */
    private const string REFERENCE_PREFIX = 'metric:';

    public function __construct(private MetricProjectFinder $projects) {}

    /**
     * Whether the words write a reference.
     */
    public function isReference(string $metric): bool
    {
        return str_starts_with($metric, self::REFERENCE_PREFIX);
    }

    /**
     * The metric of the reference; refused for one that is gone, and beside a project.
     *
     * @param  string  $reference
     * @param  Option<string>  $project
     * @return Metric
     */
    public function referenced(string $reference, Option $project = new None()): Metric
    {
        if ($project->isDefined()) {
            throw MetricRefused::because('project_with_reference');
        }

        $id = RecordReference::fromText($reference)->id;

        return Metric::findById($id)
            ->getOrThrow(MetricRefused::because('unknown_reference', ['reference' => $reference]));
    }

    /**
     * The metric of the name in the project of the writer; none when there is no such metric yet.
     *
     * @param  string  $name
     * @param  Option<string>  $projectId
     * @return Option<Metric>
     */
    public function named(string $name, Option $projectId = new None()): Option
    {
        return $this->within($projectId)->named(MetricKey::of($name))->option();
    }

    /**
     * The first metric of the project with nearly the same name.
     *
     * @param  string  $name
     * @param  Option<string>  $projectId
     * @return Option<Metric>
     */
    public function closeTo(string $name, Option $projectId = new None()): Option
    {
        return $this->within($projectId)->closeTo(MetricKey::closeTo($name))->limit(1)->option();
    }

    /**
     * The metric a tool names for reading or deleting; refused when there is none.
     *
     * @param  string  $metric
     * @param  Actor  $actor
     * @param  Option<string>  $project
     * @return Metric
     */
    public function existing(string $metric, Actor $actor, Option $project = new None()): Metric
    {
        if ($this->isReference($metric)) {
            return $this->referenced($metric, $project);
        }

        return $this->named($metric, $this->projects->projectFor($actor, $project))
            ->getOrThrow(MetricRefused::because('no_such_name', ['name' => $metric]));
    }

    /**
     * The metrics of the project, or those outside every project.
     *
     * @param  Option<string>  $projectId
     * @return \App\Engine\Domains\ModelQuery<Metric>
     */
    private function within(Option $projectId = new None()): \App\Engine\Domains\ModelQuery
    {
        foreach ($projectId as $id) {
            return Metric::query()->forProject($id);
        }

        return Metric::query()->withoutProject();
    }
}
