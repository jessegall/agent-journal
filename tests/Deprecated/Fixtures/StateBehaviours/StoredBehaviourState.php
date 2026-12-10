<?php

declare(strict_types=1);

namespace Tests\Fixtures\StateBehaviours;

use App\Deprecated\States\AgentState;

final class StoredBehaviourState extends AgentState
{
    private InboxBehaviour|null $kept = null;

    public function behaviours(): array
    {
        return [$this->kept ??= new InboxBehaviour('cached')];
    }
}
