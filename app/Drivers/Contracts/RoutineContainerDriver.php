<?php

declare(strict_types=1);

namespace App\Drivers\Contracts;

use App\Agents\Models\AgentSession;
use App\Sessions\Models\SessionTurn;

interface RoutineContainerDriver extends ContainerDriver
{
    /**
     * Hands the turn to the container routine; false when routines are switched off and the turn starts directly.
     */
    public function queueTurn(AgentSession $session, SessionTurn $turn): bool;
}
