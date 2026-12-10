<?php

declare(strict_types=1);

namespace App\Deprecated\Records\Contracts;

use App\Deprecated\States\AgentState;

/**
 * A domain whose own states every session of an agent opens with, right above the root, such as the rules the agent
 * is reminded of; each also appears in the domain's states.
 *
 * @deprecated
 */
interface BaseStateProvider
{
    /**
     * @return list<class-string<AgentState>>
     */
    public function baseStates(): array;
}
