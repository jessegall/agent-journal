<?php

declare(strict_types=1);

namespace App\Processes;

use App\Processes\Contracts\StopPlanner;
use App\Processes\Dtos\StopPreparation;
use App\Processes\Dtos\StopPreparationRequest;
use PhpOption\None;
use PhpOption\Option;

/**
 * Without scripts a stop needs no preparation and goes straight to its final checks.
 *
 * @deprecated
 */
final readonly class NoStopPreparation implements StopPlanner
{
    public function preparationCommand(StopPreparationRequest $request): Option
    {
        return None::create();
    }

    public function preparationOf(Option $prepared): StopPreparation
    {
        return StopPreparation::finalVerifications();
    }
}
