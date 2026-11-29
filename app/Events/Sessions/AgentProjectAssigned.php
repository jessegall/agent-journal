<?php

declare(strict_types=1);

namespace App\Events\Sessions;

final readonly class AgentProjectAssigned implements SessionEvent
{
    public function __construct(
        public string $agentId,
        public string $projectId,
        public string $earlierOwnerKey,
    ) {}
}
