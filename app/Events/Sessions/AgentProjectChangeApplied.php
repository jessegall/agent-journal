<?php

declare(strict_types=1);

namespace App\Events\Sessions;

final readonly class AgentProjectChangeApplied implements SessionEvent
{
    public function __construct(
        public string $changeId,
        public string $agentId,
    ) {}
}
