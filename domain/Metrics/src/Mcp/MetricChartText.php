<?php

declare(strict_types=1);

namespace Domain\Metrics\Mcp;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Metrics\Dto\MetricSelection;
use Domain\Metrics\Models\Metric;
use Domain\Metrics\Support\MetricMoment;

/**
 * The chart block of a selection, to paste into a message as it stands: its numbers are read when it is drawn.
 */
final readonly class MetricChartText
{
    /**
     * The block of a line chart titled with the name of the metric.
     *
     * @param  Metric  $metric
     * @param  MetricSelection  $selection
     * @param  Option<string>  $x  the label along the chart; none for the moment
     * @param  Option<string>  $split  the label that makes a line of each of its values
     * @return string
     */
    public static function of(Metric $metric, MetricSelection $selection, Option $x = new None(), Option $split = new None()): string
    {
        return "```chart\n".self::codeOf($metric, $selection, $x, $split)."\n```";
    }

    /**
     * The same without the lines of backticks: only what stands between them.
     *
     * @param  Metric  $metric
     * @param  MetricSelection  $selection
     * @param  Option<string>  $x
     * @param  Option<string>  $split
     * @return string
     */
    public static function codeOf(Metric $metric, MetricSelection $selection, Option $x = new None(), Option $split = new None()): string
    {
        $source = "metric: metric:{$metric->id}";

        foreach ($x as $label) {
            $source .= " by {$label}";
        }

        foreach ($split as $label) {
            $source .= ", split {$label}";
        }

        foreach ($selection->labels->values as $label => $value) {
            $source .= ", only {$label}={$value}";
        }

        foreach ($selection->from as $from) {
            $source .= ', from '.MetricMoment::sent($from, intdiv($from->getOffset(), 60));
        }

        foreach ($selection->until as $until) {
            $source .= ', until '.MetricMoment::sent($until, intdiv($until->getOffset(), 60));
        }

        return "lines: {$metric->name}\n{$source}";
    }
}
