<?php

declare(strict_types=1);

namespace Domain\Metrics\Commands\PruneMetricPoints;

use App\Engine\Bus\Attributes\InternalCommand;
use Domain\Metrics\Commands\MetricCommand;

/**
 * Deletes those of the numbers that may still be pruned, and notes on their metrics up to when.
 *
 * @extends MetricCommand<null>
 */
#[InternalCommand]
final readonly class PruneMetricPointsCommand extends MetricCommand
{
    /**
     * @param  list<string>  $pointIds
     */
    public function __construct(public array $pointIds) {}
}
