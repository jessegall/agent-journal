<?php

declare(strict_types=1);

namespace Domain\Metrics\Data;

use App\Enums\Icon;
use App\Http\Data\ListPageItemData;
use Domain\Metrics\Models\Metric;
use Domain\Metrics\Support\MetricShown;

/**
 * A metric as an item of its list, built from the model.
 */
final class MetricListItemData extends ListPageItemData
{
    /**
     * The metric with its project, unit, last number and its time, linking to its page.
     */
    public static function fromMetric(Metric $metric): ListPageItemData
    {
        $line = [...$metric->findProjectName(), ...$metric->unit];
        $latest = $metric->latestPoint;

        if ($latest !== null) {
            $line[] = MetricShown::number($latest->value);
            $line[] = MetricShown::moment($latest->moment());
        }

        return self::atRoute($metric->id, $metric->name, Icon::Activity, 'metrics.show')
            ->withLine(implode(' · ', $line));
    }
}
