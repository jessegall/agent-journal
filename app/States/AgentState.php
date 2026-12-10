<?php

declare(strict_types=1);

namespace App\States;

use App\States\Behaviors\Behaviour;

/**
 * One state on an agent's stack.
 *
 * @deprecated
 */
abstract class AgentState extends StateParticipant
{
    /**
     * @return list<Behaviour>
     */
    public function behaviours(): array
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
