<?php

declare(strict_types=1);

namespace Tests\Fixtures\StateBehaviours;

use App\Agents\Inputs\StopRequested;
use App\Deprecated\States\Behaviors\Behaviour;
use App\Deprecated\States\Contracts\Work\FinishingState;
use App\Deprecated\States\Decisions\StateReplyDecision;

final class FinishesForItselfBehaviour extends Behaviour
{
    private int $stops = 0;

    public function __construct(private readonly FinishingState $owner) {}

    public function onStopRequested(StopRequested $input): StateReplyDecision
    {
        $this->stops++;

        if ($this->owner->isFinished()) {
            return StateReplyDecision::delegate();
        }

        return StateReplyDecision::deny('Still working');
    }
}
