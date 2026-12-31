<?php

declare(strict_types=1);

namespace Domain\Metrics\Commands\DeleteMetricPoint;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\ChangesOwnRows;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\Metrics\Commands\MetricCommand;
use Domain\Metrics\Models\Metric;

/**
 * Deletes one number and its changes; the metric stays.
 *
 * @extends MetricCommand<null>
 */
#[PageCommand]
#[ChangesOwnRows]
#[Policy(Metric::class, Authorize::Delete)]
final readonly class DeleteMetricPointCommand extends MetricCommand
{
    public function __construct(
        #[Target(Metric::class)]
        public string $metricId,
        public string $pointId,
        public int $version,
    ) {}
}
