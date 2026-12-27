<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Dto;

use App\Engine\Drivers\DriverStartOptions;
use App\Engine\Sessions\TurnCollector;

/**
 * A requested turn in the run it is played in: how its driver starts there, and what is collected of it.
 */
final readonly class PlayedTurn
{
    public function __construct(
        public RequestedTurn $request,
        public DriverStartOptions $start,
        public RunOrigin $origin,
        public TurnCollector $collector,
    ) {}
}
