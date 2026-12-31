<?php

declare(strict_types=1);

namespace Domain\Metrics\Charts;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Http\Attributes\DataResolver;
use App\Http\Charts\ChartNumbersData;
use App\Http\Charts\ChartStatus;
use App\Http\Charts\Contracts\ChartSource;
use Domain\Metrics\Events\MetricEvent;
use Domain\Metrics\Models\Metric;
use Domain\Metrics\Models\MetricPoint;
use Domain\Metrics\Support\MetricMoment;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Support\Collection;
use Override;

/**
 * Gives the charts the stored numbers of the metrics their lines name, all in one read of the numbers.
 */
final readonly class MetricChartSource implements ChartSource
{
    public function __construct(
        private Gate $gate,
        private MetricChartTable $tables,
        private MetricChartPoints $points,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function word(): string
    {
        return 'metric';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function readMany(array $lines, Actor $viewer): array
    {
        $asked = [];

        foreach ($lines as $line) {
            foreach (MetricChartLine::read($line) as $read) {
                $asked[$line] = $read;
            }
        }

        $ids = array_values(array_unique(array_column($asked, 'metricId')));

        $allowed = Metric::query()->whereKey($ids)->get()
            ->filter(fn (Metric $metric): bool => $this->gate->forUser($viewer)->allows('view', $metric))
            ->keyBy('id');

        $readable = array_filter($asked, static fn (MetricChartLine $line): bool => $allowed->has($line->metricId));
        $points = $this->points->of(array_values($readable), $allowed);
        $charts = [];

        foreach ($lines as $line) {
            $charts[] = Option::fromValue($readable[$line] ?? null)
                ->map(fn (MetricChartLine $read): ChartNumbersData => $this->chartOf(
                    $allowed->get($read->metricId),
                    $read,
                    $points->get($read->line, new Collection()),
                ))
                ->getOrElse(new ChartNumbersData($line, ChartStatus::Gone));
        }

        return $charts;
    }

    /**
     * @param  Metric  $metric
     * @param  MetricChartLine  $line
     * @param  Collection<int, MetricPoint>  $points
     * @return ChartNumbersData
     */
    private function chartOf(Metric $metric, MetricChartLine $line, Collection $points): ChartNumbersData
    {
        [$status, $table] = $points->count() > MetricChartTable::CELL_LIMIT
            ? [ChartStatus::Narrow, new None()]
            : $this->tables->of($metric->name, $points, $line);

        $since = $points->max(static fn (MetricPoint $point): string => $point->updated_at->toIso8601String());

        $isPartial = $metric->completeFrom()
            ->filter(static fn ($complete): bool => $line->selection->from
                ->filter(static fn ($from): bool => $from >= $complete)
                ->isEmpty())
            ->isDefined();

        return new ChartNumbersData(
            $line->line,
            $status,
            $table,
            Option::fromValue($since),
            $isPartial,
            DataResolver::broadcastNamesAt([MetricEvent::class], [new RecordReference('metric', $metric->id)]),
            new Some(route('metrics.show', $metric->id, false)),
        );
    }
}
