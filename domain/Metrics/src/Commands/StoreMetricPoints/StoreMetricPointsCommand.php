<?php

declare(strict_types=1);

namespace Domain\Metrics\Commands\StoreMetricPoints;

use App\Engine\Bus\Attributes\ChangesOwnRows;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Metrics\Commands\MetricCommand;
use Domain\Metrics\Dto\MetricBatch;
use Domain\Metrics\Dto\StoredMetric;

/**
 * Saves numbers under a metric, which it starts when there is none: all of them or none.
 *
 * Writers of different numbers never meet: each adds rows of its own.
 *
 * @extends MetricCommand<StoredMetric>
 */
#[ChangesOwnRows]
final readonly class StoreMetricPointsCommand extends MetricCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(public MetricBatch $batch) {}
}
