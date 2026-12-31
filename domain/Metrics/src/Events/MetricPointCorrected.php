<?php

declare(strict_types=1);

namespace Domain\Metrics\Events;

/**
 * A number was corrected.
 */
final readonly class MetricPointCorrected implements MetricEvent
{
    public function __construct(public string $metricId) {}
}
