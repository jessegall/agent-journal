<?php

declare(strict_types=1);

namespace App\Drivers\Contracts;

use App\Agents\Models\AgentSession;
use App\Sessions\Models\SessionTurn;

interface RoutineContainerDriver extends ContainerDriver
{
    public function queueTurn(AgentSession $session, SessionTurn $turn): bool;
}
