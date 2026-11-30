<?php

declare(strict_types=1);

namespace App\Sessions;

use App\Models\Agents\AgentRuntime;
use App\Models\Agents\AgentStackRow;
use App\States\StackRestorer;
use App\States\StopHoldState;
use App\Values\StackTarget;

/**
 * Whether a session is held from new work by a live state on its stack, such as the hold a Stop put on it: read for
 * one session where a turn opens, a retry runs or a Resume asks, and for many where agents are listed.
 */
final readonly class StopHolds
{
    public function __construct(private StackRestorer $restorer) {}

    public function holds(StackTarget $target): bool
    {
        return $this->sessionsHeld([$target->sessionId]) !== [];
    }

    /**
     * Whether the session the runtime runs is held from new work.
     */
    public function holdsSessionOf(AgentRuntime $runtime): bool
    {
        return $this->sessionsHeld([$runtime->agent_session_id]) !== [];
    }

    /**
     * The sessions of these that a live state holds from new work.
     *
     * @param  list<string>  $sessionIds
     * @return list<string>
     */
    public function sessionsHeld(array $sessionIds): array
    {
        $held = [];

        foreach (AgentStackRow::findActiveOfSessionsHolding($sessionIds, StopHoldState::TYPE) as $row) {
            if ($this->restorer->restore($row->frames, $row->target)->isHeldFromWork()) {
                $held[] = $row->session_id;
            }
        }

        return $held;
    }
}
