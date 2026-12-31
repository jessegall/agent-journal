<?php

declare(strict_types=1);

namespace Domain\Metrics\Commands\CorrectMetricPoint;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\ChangesOwnRows;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Metrics\Commands\MetricCommand;
use Domain\Metrics\Dto\PointCorrection;
use Domain\Metrics\Models\Metric;
use Domain\Metrics\Resources\MetricPointResource;

/**
 * Corrects one number and keeps what it was.
 *
 * @extends MetricCommand<MetricPointResource>
 */
#[ChangesOwnRows]
#[Policy(Metric::class, Authorize::Update)]
final readonly class CorrectMetricPointCommand extends MetricCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Metric::class)]
        public string $metricId,
        public PointCorrection $correction,
    ) {}
}
