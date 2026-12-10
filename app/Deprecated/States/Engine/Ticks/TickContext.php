<?php

declare(strict_types=1);

namespace App\Deprecated\States\Engine\Ticks;

use App\Deprecated\States\Data\StackTarget;
use Carbon\CarbonImmutable;
use App\Deprecated\States\Engine\Ticks\ElapsedTime;

/**
 * What a ticking state is told: the time of this tick, the time since its last settled tick (never null), when its
 * frame entered the stack, and the stack it sits on.
 *
 * @deprecated
 */
final readonly class TickContext
{
    public function __construct(
        public CarbonImmutable $now,
        public ElapsedTime $delta,
        public CarbonImmutable $enteredAt,
        public StackTarget $target,
    ) {}
}
