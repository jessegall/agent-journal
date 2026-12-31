<?php

declare(strict_types=1);

namespace Domain\Metrics\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\Attributes\PlacedIn;
use Domain\Metrics\Models\Metric;

/**
 * A metric changed the project it belongs to.
 */
#[PlacedIn(Metric::class, 'metricId')]
interface MetricMoveEvent extends BusMessage
{
    /**
     * The id of the metric the event is about.
     */
    public string $metricId { get; }
}
