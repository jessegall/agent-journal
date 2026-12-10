<?php

declare(strict_types=1);

namespace App\Deprecated\Processes;

use App\Deprecated\Processes\Contracts\StopPlanner;
use App\Deprecated\Processes\Dtos\StopPreparation;
use App\Deprecated\Processes\Dtos\StopPreparationRequest;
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
