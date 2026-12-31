<?php

declare(strict_types=1);

namespace Domain\Metrics\Http\Resolvers;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\PageActionData;
use Domain\Metrics\Commands\CorrectMetricValue\CorrectMetricValueCommand;
use Domain\Metrics\Commands\DeleteMetricPoint\DeleteMetricPointCommand;
use Domain\Metrics\Data\MetricActionsData;
use Domain\Metrics\Data\MetricChangeData;
use Domain\Metrics\Data\MetricData;
use Domain\Metrics\Data\MetricNumberData;
use Domain\Metrics\Data\MetricNumbersData;
use Domain\Metrics\Dto\MetricLabels;
use Domain\Metrics\Dto\MetricSelection;
use Domain\Metrics\Mcp\MetricChartText;
use Domain\Metrics\Models\Metric;
use Domain\Metrics\Models\MetricPoint;
use Domain\Metrics\Models\MetricPointChange;
use Domain\Metrics\Support\MetricShown;
use Illuminate\Support\Collection;

/**
 * Reads what a metric's page shows: the metric itself, and one page of its numbers with what each read before.
 */
final readonly class MetricPageBuilder
{
    /**
     * How many numbers one page shows.
     */
    private const int PAGE_SIZE = 50;

    /**
     * The most earlier values one page shows.
     */
    private const int CHANGE_LIMIT = 200;

    public function __construct(private ActorNameReader $names) {}

    /**
     * The metric with its actions.
     */
    public function metric(Metric $metric): MetricData
    {
        return new MetricData($metric->id, $metric->name, MetricActionsData::deletionOf($metric));
    }

    /**
     * The metric's project, unit and owner.
     */
    public function lineOf(Metric $metric): string
    {
        $owner = $this->names->nameOrGone($metric->actor_id);

        return implode(' · ', [...$metric->findProjectName(), ...$metric->unit, $owner]);
    }

    /**
     * The source of the chart of all numbers, along a label whose values are numbers when the newest one has one.
     *
     * @param  Metric  $metric
     * @return Option<string>
     */
    public function chartOf(Metric $metric): Option
    {
        $selection = new MetricSelection(new MetricLabels());
        $latest = $metric->latestOf($selection, 1)->first();

        if ($latest === null) {
            return new None();
        }

        $x = new None();
        $split = new None();

        foreach ((array) $latest->labels as $name => $value) {
            if (is_int($value) && $x->isEmpty()) {
                $x = new Some($name);
            } elseif (! is_int($value) && $split->isEmpty()) {
                $split = new Some($name);
            }
        }

        return new Some(MetricChartText::codeOf($metric, $selection, $x, $split));
    }

    /**
     * The page of numbers asked for, the first being the newest.
     */
    public function numbers(Metric $metric, int $page): MetricNumbersData
    {
        $selection = new MetricSelection(new MetricLabels());
        $total = $metric->summaryOf($selection)->count;
        $pages = max(1, (int) ceil($total / self::PAGE_SIZE));
        $page = min($pages, max(1, $page));
        $points = $metric->points()->latestFirst()->forPage($page, self::PAGE_SIZE)->get();
        $changes = $metric->changesOf(array_values($points->modelKeys()), self::CHANGE_LIMIT);
        $actorIds = $points->pluck('actor_id')->merge($changes->pluck('actor_id'))->unique()->values()->all();
        $names = $this->names->namesOf($actorIds);
        $changesByPoint = $changes->groupBy('point_id');

        $rows = $points->map(fn (MetricPoint $point): MetricNumberData => $this->rowOf(
            $metric,
            $point,
            $changesByPoint->get($point->id, new Collection()),
            $names,
        ))->values()->all();

        return new MetricNumbersData($rows, $total, $page, $pages);
    }

    /**
     * @param  Metric  $metric
     * @param  MetricPoint  $point
     * @param  Collection<int, MetricPointChange>  $changes
     * @param  array<string, string>  $names
     * @return MetricNumberData
     */
    private function rowOf(Metric $metric, MetricPoint $point, Collection $changes, array $names): MetricNumberData
    {
        $labels = MetricShown::labels((array) $point->labels);

        $earlier = $changes->map(fn (MetricPointChange $change): MetricChangeData => $this->changeOf(
            $change,
            $labels,
            $names,
        ))->values()->all();

        $address = ReaderActionAddress::of(DeleteMetricPointCommand::class, $metric->id, [
            'point' => $point->id,
            'version' => $point->version,
            'notice' => __('metrics.actions.number_deleted'),
        ]);

        $delete = PageActionData::post(__('core.frontend.words.delete'), $address)
            ->withConfirm(__('metrics.actions.delete_number_question'))
            ->withConfirmLine(MetricShown::number($point->value))
            ->withConfirmLabel(__('core.frontend.words.delete'))
            ->asDangerous();

        return new MetricNumberData(
            $point->id,
            MetricShown::number($point->value),
            $point->version,
            $point->moment()->toIso8601String(),
            $labels,
            $names[$point->actor_id] ?? $point->actor_id,
            $earlier,
            ReaderActionAddress::of(CorrectMetricValueCommand::class, $metric->id, [
                'point' => $point->id,
                'version' => $point->version,
            ]),
            $delete,
        );
    }

    /**
     * @param  MetricPointChange  $change
     * @param  string  $currentLabels
     * @param  array<string, string>  $names
     * @return MetricChangeData
     */
    private function changeOf(MetricPointChange $change, string $currentLabels, array $names): MetricChangeData
    {
        $was = MetricShown::number($change->value);
        $labels = MetricShown::labels((array) $change->labels);

        if ($labels !== $currentLabels && $labels !== '') {
            $was .= " · {$labels}";
        }

        return new MetricChangeData(
            $was,
            $names[$change->actor_id] ?? $change->actor_id,
            $change->created_at->toImmutable()->toIso8601String(),
        );
    }
}
