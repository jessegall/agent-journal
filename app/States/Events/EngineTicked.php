<?php

declare(strict_types=1);

namespace App\States\Events;

use App\Bus\Results\DefersUntilCommit;
use App\States\Engine\Ticks\ElapsedTime;
use Carbon\CarbonImmutable;

/**
 * One engine pass ran: the time it started and how long since the previous dispatched pass started, or since the
 * engine took its lock for the first pass. It names no frame and no stack.
 */
final readonly class EngineTicked implements EngineEvent
{
    use DefersUntilCommit;

    public function __construct(
        public CarbonImmutable $now,
        public ElapsedTime $sincePrevious,
    ) {}
}
