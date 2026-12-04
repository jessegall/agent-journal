<?php

declare(strict_types=1);

namespace Tests\Fixtures\StateBehaviors;

use App\States\AgentState;
use Tests\Fixtures\StateBehaviors\InboxBehavior as WatchesInbox;

class InboxBehaviorState extends AgentState
{
    public function __construct(private readonly bool $receivesFacts) {}

    #[\Override]
    public function behaviors(): array
    {
        $behaviors = [];

        if ($this->receivesFacts) {
            $behaviors[] = new WatchesInbox('first');
            $behaviors[] = new WatchesInbox('second');
        }

        return $behaviors;
    }
}
