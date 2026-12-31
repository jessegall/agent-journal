<?php

declare(strict_types=1);

namespace Domain\Metrics\Commands\DeleteMetric;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Metrics\Models\Metric;

#[Handles(DeleteMetricCommand::class)]
final readonly class DeleteMetricHandler extends CommandHandler
{
    /**
     * Deletes the metric.
     */
    public function handle(DeleteMetricCommand $command, Metric $metric): void
    {
        $metric->delete();
    }
}
