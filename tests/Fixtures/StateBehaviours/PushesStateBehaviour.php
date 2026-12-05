<?php

declare(strict_types=1);

namespace Tests\Fixtures\StateBehaviours;

use App\States\AgentState;
use App\States\Behaviors\Behaviour;

final class PushesStateBehaviour extends Behaviour
{
    public function onEnter(): AgentState
    {
        return new StoredBehaviourState();
    }
}
