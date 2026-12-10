<?php

declare(strict_types=1);

namespace App\Deprecated\States;

use App\Deprecated\States\Behaviors\Behaviour;
use App\Deprecated\States\StateParticipant;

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
