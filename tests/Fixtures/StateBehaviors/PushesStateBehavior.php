<?php

declare(strict_types=1);

namespace Tests\Fixtures\StateBehaviors;

use App\States\AgentState;
use App\States\Behaviors\Behavior;

final class PushesStateBehavior extends Behavior
{
    public function onEnter(): AgentState
    {
        return new StoredBehaviorState();
    }
}
