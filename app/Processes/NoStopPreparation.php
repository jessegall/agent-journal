<?php

declare(strict_types=1);

namespace App\Processes;

use App\Processes\Contracts\StopPlanner;
use App\Processes\Dtos\StopPreparation;
use App\Processes\Dtos\StopPreparationRequest;

/**
 * Without scripts a stop needs no preparation and goes straight to its final checks.
 */
final readonly class NoStopPreparation implements StopPlanner
{
    public function prepare(StopPreparationRequest $request): StopPreparation
    {
        return StopPreparation::finalChecks();
    }
}
