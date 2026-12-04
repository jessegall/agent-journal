<?php

declare(strict_types=1);

namespace Tests\Fixtures\StateBehaviors;

use App\States\AgentState;

final class StoredBehaviorState extends AgentState
{
    private InboxBehavior|null $kept = null;

    public function behaviors(): array
    {
        return [$this->kept ??= new InboxBehavior('cached')];
    }
}
