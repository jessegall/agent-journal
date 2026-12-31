<?php

declare(strict_types=1);

namespace Domain\Metrics\Commands\DeleteMetric;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Enums\PageOutcome;
use Domain\Metrics\Commands\MetricCommand;
use Domain\Metrics\Models\Metric;

/**
 * Deletes a metric with all its numbers and their changes.
 *
 * @extends MetricCommand<null>
 */
#[PageCommand(outcome: PageOutcome::List)]
#[Policy(Metric::class, Authorize::Delete)]
final readonly class DeleteMetricCommand extends MetricCommand
{
    public function __construct(
        #[Target(Metric::class)]
        public string $metricId,
    ) {}
}
