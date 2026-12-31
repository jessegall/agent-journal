<?php

declare(strict_types=1);

namespace Domain\Metrics\Commands\CorrectMetricPoint;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Metrics\Models\Metric;
use Domain\Metrics\Models\MetricPoint;

#[Handles(CorrectMetricPointCommand::class)]
final readonly class CorrectMetricPointHandler extends CommandHandler
{
    /**
     * Corrects the number.
     */
    public function handle(CorrectMetricPointCommand $command, Metric $metric, Actor $actor): MetricPoint
    {
        return $metric->correctPoint($actor, $command->correction);
    }
}
