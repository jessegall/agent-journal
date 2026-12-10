<?php

declare(strict_types=1);

namespace App\Deprecated\States\Contracts\Work;

/**
 * A state that can wait on the agent to act, such as on unread messages, so a turn request of an idle agent opens a
 * turn for it. A state without it never waits on the agent.
 *
 * @deprecated
 */
interface WaitingState
{
    /**
     * Whether the state waits on the agent now, answered from its own values.
     */
    public function isWaitingOnAgent(): bool;
}
