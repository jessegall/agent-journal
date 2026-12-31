<?php

declare(strict_types=1);

namespace Domain\Metrics\Events;

/**
 * Numbers were saved under a metric.
 */
final readonly class MetricPointsStored implements MetricEvent
{
    public function __construct(public string $metricId) {}
}
