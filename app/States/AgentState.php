<?php

declare(strict_types=1);

namespace App\States;

use App\States\Behaviors\Behavior;

/**
 * One state on an agent's stack.
 */
abstract class AgentState extends StateParticipant
{
    /**
     * @return list<Behavior>
     */
    public function behaviors(): array
    {
        return [];
    }

    // ----------[ Lifecycle ]----------

    /**
     * @return iterable<AgentState>
     */
    public function initialChildren(): iterable
    {
        return [];
    }
}
