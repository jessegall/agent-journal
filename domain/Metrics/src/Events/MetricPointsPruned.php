<?php

declare(strict_types=1);

namespace Domain\Metrics\Events;

/**
 * The oldest numbers a feed sent were deleted.
 */
final readonly class MetricPointsPruned implements MetricEvent
{
    public function __construct(public string $metricId) {}
}
