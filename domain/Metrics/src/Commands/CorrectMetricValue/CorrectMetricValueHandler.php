<?php

declare(strict_types=1);

namespace Domain\Metrics\Commands\CorrectMetricValue;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Metrics\Dto\PointCorrection;
use Domain\Metrics\Exceptions\MetricRefused;
use Domain\Metrics\Models\Metric;
use Domain\Metrics\Models\MetricPoint;
use Domain\Metrics\Support\MetricNumber;

#[Handles(CorrectMetricValueCommand::class)]
final readonly class CorrectMetricValueHandler extends CommandHandler
{
    /**
     * Corrects the value of the number.
     */
    public function handle(CorrectMetricValueCommand $command, Metric $metric, Actor $actor): MetricPoint
    {
        $value = MetricNumber::written(str_replace(',', '', $command->value))
            ->getOrThrow(MetricRefused::typed('bad_value'));

        return $metric->correctPoint($actor, new PointCorrection($command->pointId, $command->version, $value));
    }
}
