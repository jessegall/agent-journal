<?php

declare(strict_types=1);

namespace Domain\Metrics\Events;

/**
 * A metric was created.
 */
final readonly class MetricCreated implements MetricEvent
{
    public function __construct(public string $metricId) {}
}
