<?php

declare(strict_types=1);

namespace App\Agents\Values;

use App\Agents\Enums\AgentProjectOutcome;
use App\Values\ProjectOwner;

final readonly class AgentProjectReceipt
{
    public function __construct(
        public string $agentId,
        public ProjectOwner $target,
        public AgentProjectOutcome $outcome,
        public bool $hasEndedSession,
        public ProjectOwner|null $cancelledTarget = null,
    ) {}
}
