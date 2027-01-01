<?php

declare(strict_types=1);

namespace Domain\Metrics\Charts;

use App\Engine\Domains\QueryLimit;
use Domain\Metrics\Models\Metric;
use Domain\Metrics\Models\MetricPoint;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Reads the numbers many chart lines ask for in one query, at most a full read of records at once.
 */
final readonly class MetricChartPoints
{
    /**
     * The numbers of each line, the newest first, one more than a chart draws so a bigger one shows.
     *
     * @param  list<MetricChartLine>  $lines
     * @param  Collection<string, Metric>  $metrics  by their id, one for each line
     * @return Collection<string, Collection<int, MetricPoint>> by the line
     */
    public function of(array $lines, Collection $metrics): Collection
    {
        if ($lines === []) {
            return new Collection();
        }

        $query = $this->queryOf(0, $lines[0], $metrics);

        foreach (array_slice($lines, 1, preserve_keys: false) as $place => $line) {
            $query->unionAll($this->queryOf($place + 1, $line, $metrics));
        }

        // A full read may have left numbers out, so fewer lines are read at once.
        $points = $query->limit(QueryLimit::RECORD_LIMIT)->get();

        if ($points->count() === QueryLimit::RECORD_LIMIT && count($lines) > 1) {
            $halves = array_chunk($lines, max(1, (int) ceil(count($lines) / 2)));

            return $this->of($halves[0], $metrics)->union($this->of($halves[1], $metrics));
        }

        /**
         * @var Collection<string, Collection<int, MetricPoint>> $byLine
         */
        $byLine = $points->toBase()->groupBy(static fn (MetricPoint $point): string => $lines[(int) $point->getAttribute('line')]->line)
            ->map(static fn (Collection $group): Collection => $group->sortByDesc(
                static fn (MetricPoint $point): string => $point->at->format('Y-m-d H:i:s.v').$point->id,
            )->values());

        return $byLine;
    }

    /**
     * @param  int  $place
     * @param  MetricChartLine  $line
     * @param  Collection<string, Metric>  $metrics
     * @return Builder<MetricPoint>
     */
    private function queryOf(int $place, MetricChartLine $line, Collection $metrics): Builder
    {
        return $metrics->get($line->metricId)->points()->getQuery()
            ->select('metric_points.*')
            ->selectRaw('? as line', [$place])
            ->selected($line->selection)
            ->latestFirst()
            ->limit(MetricChartTable::CELL_LIMIT + 1);
    }
}
