<?php

declare(strict_types=1);

namespace Tests\Fixtures\Hooks\StopHold;

use App\Agents\Drivers\Enums\PauseReason;
use App\Models\Agents\AgentRuntime;

/**
 * A handler that holds a runtime for a Stop and releases it by hand, outside the stack: both writes are found.
 */
final readonly class HoldsRuntimeOnStop
{
    public function handle(AgentRuntime $runtime): void
    {
        $runtime->pauseFor(PauseReason::Interrupted);
        $runtime->releaseAttention();
        $runtime->pauseFor(PauseReason::NeedsAttention);
    }
}
