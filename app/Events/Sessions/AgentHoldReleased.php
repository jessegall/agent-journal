<?php

declare(strict_types=1);

namespace App\Events\Sessions;

use App\Agents\Drivers\Enums\PauseReason;
use App\Support\ActorReference;

/**
 * A user released a runtime's hold: the audit record of which hold, who released it and why.
 */
final readonly class AgentHoldReleased implements SessionEvent
{
    public function __construct(
        public string $runtimeId,
        public PauseReason $hold,
        public ActorReference $actor,
        public string $reason,
    ) {}
}
