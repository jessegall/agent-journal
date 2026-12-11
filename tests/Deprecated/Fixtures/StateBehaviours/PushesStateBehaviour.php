<?php

declare(strict_types=1);

namespace Tests\Fixtures\StateBehaviours;

use App\Engine\States\ActorState as AgentState;
use App\Engine\States\Behaviour;

final class PushesStateBehaviour extends Behaviour
{
    public function onEnter(): AgentState
    {
        return new StoredBehaviourState();
    }
}
