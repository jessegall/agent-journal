<?php

declare(strict_types=1);

namespace Domain\Metrics\Commands\DeleteMetricPoint;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Metrics\Models\Metric;

#[Handles(DeleteMetricPointCommand::class)]
final readonly class DeleteMetricPointHandler extends CommandHandler
{
    /**
     * Deletes the number.
     */
    public function handle(DeleteMetricPointCommand $command, Metric $metric): void
    {
        $metric->deletePoint($command->pointId, $command->version);
    }
}
