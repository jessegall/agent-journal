<?php

declare(strict_types=1);

namespace Tests\Fixtures\StateBehaviors;

use App\Agents\Inputs\StopRequested;
use App\States\Behaviors\Behavior;
use App\States\Contracts\Work\FinishingState;
use App\States\Decisions\Decision;

final class FinishesForItselfBehavior extends Behavior
{
    private int $stops = 0;

    public function __construct(private readonly FinishingState $owner) {}

    public function onStopRequested(StopRequested $input): Decision
    {
        $this->stops++;

        if ($this->owner->isFinished()) {
            return Decision::delegate();
        }

        return Decision::deny('Still working');
    }
}
