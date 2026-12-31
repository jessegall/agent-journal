<?php

declare(strict_types=1);

namespace Domain\Metrics\Commands\MoveMetricsOfProject;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Metrics\Models\Metric;

#[Handles(MoveMetricsOfProjectCommand::class)]
final readonly class MoveMetricsOfProjectHandler extends CommandHandler
{
    /**
     * Moves each metric as it is.
     */
    public function handle(MoveMetricsOfProjectCommand $command): void
    {
        $taken = Metric::takenNamesIn($command->destinationId);

        foreach (Metric::query()->forProject($command->projectId)->inPartsById() as $metric) {
            if (! in_array($metric->name_key, $taken, true)) {
                $metric->moveTo($command->destinationId);
            }
        }
    }
}
