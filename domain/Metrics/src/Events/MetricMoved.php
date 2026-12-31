<?php

declare(strict_types=1);

namespace Domain\Metrics\Events;

/**
 * A metric went to another project, or to none.
 */
final readonly class MetricMoved implements MetricEvent
{
    public function __construct(public string $metricId) {}
}
