<?php

declare(strict_types=1);

namespace App\Events\Sessions;

use App\Sessions\Contracts\AgentProjectEvent;

final readonly class AgentProjectUnassigned implements AgentProjectEvent
{
    public function __construct(
        public string $agentId,
        public string $projectId,
    ) {}
}
