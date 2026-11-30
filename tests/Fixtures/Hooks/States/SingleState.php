<?php

declare(strict_types=1);

namespace Tests\Fixtures\Hooks\States;

use App\States\AgentState;
use App\States\Contracts\Work\UniqueState;

/**
 * A test state of which the stack keeps one frame, whatever subject it is pushed for.
 */
final class SingleState extends AgentState implements UniqueState
{
    public function isWaitingOnAgent(): bool
    {
        return false;
    }
}
