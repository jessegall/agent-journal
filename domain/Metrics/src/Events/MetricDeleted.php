<?php

declare(strict_types=1);

namespace Domain\Metrics\Events;

/**
 * A metric was deleted with its numbers.
 */
final readonly class MetricDeleted implements MetricEvent
{
    public function __construct(public string $metricId) {}
}
