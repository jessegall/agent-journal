<?php

declare(strict_types=1);

namespace App\Deprecated\States\Contracts\Work;

use App\Deprecated\States\AgentState;
use App\Deprecated\States\Data\StackTarget;

/**
 * Pushes a state onto a running agent's stack for the user acting in this request, inside the caller's
 * StackTransactionRunner.
 * Only a user may; the agent stays the target and its own profile decides at each hook.
 *
 * @deprecated
 */
interface UserStack
{
    /**
     * Puts the state on top of the user's stack for the target.
     */
    public function push(StackTarget $target, AgentState $state): void;
}
