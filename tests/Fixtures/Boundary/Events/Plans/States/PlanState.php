<?php

declare(strict_types=1);

namespace Tests\Fixtures\Boundary\Events\Plans\States;

use App\Deprecated\States\AgentState;
use Tests\Fixtures\Boundary\Events\Tasks\Events\TaskClosed as Closed;

final class PlanState extends AgentState
{
    public function onTaskClosed(Closed $event): void {}

    public function isWaitingOnAgent(): bool
    {
        return false;
    }
}
