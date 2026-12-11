<?php

declare(strict_types=1);

namespace Tests\Fixtures\StateBehaviours;

use App\Engine\States\ActorState as AgentState;
use Tests\Fixtures\StateBehaviours\InboxBehaviour as WatchesInbox;

class InboxBehaviourState extends AgentState
{
    public function __construct(private readonly bool $receivesFacts) {}

    #[\Override]
    public function behaviours(): array
    {
        $behaviours = [];

        if ($this->receivesFacts) {
            $behaviours[] = new WatchesInbox('first');
            $behaviours[] = new WatchesInbox('second');
        }

        return $behaviours;
    }
}
