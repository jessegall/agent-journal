<?php

declare(strict_types=1);

namespace Domain\Metrics\Charts;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Charts\ChartStatus;
use Domain\Metrics\Models\MetricPoint;
use Domain\Metrics\Support\MetricShown;
use Illuminate\Support\Collection;

/**
 * Lays the numbers of one chart line out as the rows of a table: a row for each place along the chart and a column for
 * each line. A missing number stays missing.
 */
final readonly class MetricChartTable
{
    /**
     * The most lines a chart draws from one metric.
     */
    public const int SERIES_LIMIT = 4;

    /**
     * The most cells a table holds; nothing is cut off, a bigger one is refused.
     */
    public const int CELL_LIMIT = 200;

    private const string MISSING = '—';

    /**
     * The table, or why there is none.
     *
     * @param  string  $name
     * @param  Collection<int, MetricPoint>  $points  the newest first
     * @param  MetricChartLine  $line
     * @return array{ChartStatus, Option<string>} the table only when the chart is ready
     */
    public function of(string $name, Collection $points, MetricChartLine $line): array
    {
        if ($points->isEmpty()) {
            return [ChartStatus::Empty, new None()];
        }

        $places = [];
        $series = [];
        $cells = [];

        foreach ($points->reverse() as $point) {
            $labels = (array) $point->labels;

            foreach ([...$line->x, ...$line->split] as $needed) {
                if (! array_key_exists($needed, $labels)) {
                    return [ChartStatus::Labels, new None()];
                }
            }

            [$place, $written] = $this->placeOf($point, $line->x);

            $column = $line->split->map(static fn (string $split): string => (string) $labels[$split])
                ->getOrElse($name);

            if (isset($cells[$place][$column])) {
                return [ChartStatus::Labels, new None()];
            }

            $places[$place] = $written;

            $series[$column] = true;

            $cells[$place][$column] = MetricShown::number($point->value);
        }

        if (count($series) > self::SERIES_LIMIT || count($places) * count($series) > self::CELL_LIMIT) {
            return [ChartStatus::Narrow, new None()];
        }

        ksort($places, SORT_NATURAL);

        $header = $line->x->getOrElse(__('metrics.chart.time'));
        $rows = [$this->rowOf($header, array_keys($series)), $this->rowOf('---', array_fill(0, count($series), '---'))];

        foreach ($places as $place => $written) {
            $values = array_map(
                static fn (int|string $column): string => $cells[$place][$column] ?? self::MISSING,
                array_keys($series),
            );

            $rows[] = $this->rowOf($written, $values);
        }

        return [ChartStatus::Ready, new Some(implode("\n", $rows))];
    }

    /**
     * What places a number along the chart, and how that place is written.
     *
     * @param  MetricPoint  $point
     * @param  Option<string>  $x
     * @return array{string, string}
     */
    private function placeOf(MetricPoint $point, Option $x = new None()): array
    {
        foreach ($x as $label) {
            $value = (string) ((array) $point->labels)[$label];

            return [$value, $value];
        }

        $at = $point->moment();

        return [$at->utc()->format('Y-m-d H:i:s.v'), MetricShown::moment($at)];
    }

    /**
     * @param  int|string  $first
     * @param  list<int|string>  $others
     * @return string
     */
    private function rowOf(int|string $first, array $others): string
    {
        return '| '.implode(' | ', [$first, ...$others]).' |';
    }
}
