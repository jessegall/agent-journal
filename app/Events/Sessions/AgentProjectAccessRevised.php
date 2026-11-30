<?php

declare(strict_types=1);

namespace App\Events\Sessions;

use App\Sessions\Contracts\AgentProjectEvent;

/**
 * The projects an agent may work in changed, and its project revision moved on.
 */
final readonly class AgentProjectAccessRevised implements AgentProjectEvent
{
    public function __construct(
        public string $agentId,
        public int $projectRevision,
    ) {}
}
