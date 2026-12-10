<?php

declare(strict_types=1);

namespace Tests\Fixtures\StateBehaviours;

use App\Deprecated\States\AgentState;
use App\Deprecated\States\Behaviors\Behaviour;

final class PushesStateBehaviour extends Behaviour
{
    public function onEnter(): AgentState
    {
        return new StoredBehaviourState();
    }
}
