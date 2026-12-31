<?php

declare(strict_types=1);

namespace Domain\Metrics\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\Attributes\PlacedIn;
use Domain\Metrics\Models\Metric;

/**
 * Something happened to a metric or its numbers.
 */
#[PlacedIn(Metric::class, 'metricId')]
interface MetricEvent extends BusMessage
{
    /**
     * The id of the metric the event is about.
     */
    public string $metricId { get; }
}
