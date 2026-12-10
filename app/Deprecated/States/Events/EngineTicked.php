<?php

declare(strict_types=1);

namespace App\Deprecated\States\Events;

use App\Deprecated\States\Engine\Ticks\ElapsedTime;
use Carbon\CarbonImmutable;
use App\Deprecated\States\Events\EngineEvent;

/**
 * One engine pass ran: the time it started and how long since the previous dispatched pass started, or since the
 * engine took its lock for the first pass. It names no frame and no stack.
 *
 * @deprecated
 */
final readonly class EngineTicked implements EngineEvent
{
    public function __construct(
        public CarbonImmutable $now,
        public ElapsedTime $sincePrevious,
    ) {}
}
