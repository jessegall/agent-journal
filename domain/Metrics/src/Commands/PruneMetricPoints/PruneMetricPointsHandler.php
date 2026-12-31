<?php

declare(strict_types=1);

namespace Domain\Metrics\Commands\PruneMetricPoints;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Metrics\Models\Metric;
use Domain\Metrics\Models\MetricPoint;

#[Handles(PruneMetricPointsCommand::class)]
final readonly class PruneMetricPointsHandler extends CommandHandler
{
    /**
     * Prunes the numbers, metric by metric.
     */
    public function handle(PruneMetricPointsCommand $command): void
    {
        $points = new MetricPoint()->prunable()->whereKey($command->pointIds)->get()->groupBy('metric_id');
        $metrics = Metric::query()->whereKey($points->keys()->all())->get();

        foreach ($metrics as $metric) {
            $metric->prunePoints($points->get($metric->id));
        }
    }
}
