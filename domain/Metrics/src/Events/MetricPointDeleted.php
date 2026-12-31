<?php

declare(strict_types=1);

namespace Domain\Metrics\Events;

/**
 * A number was deleted.
 */
final readonly class MetricPointDeleted implements MetricEvent
{
    public function __construct(public string $metricId) {}
}
