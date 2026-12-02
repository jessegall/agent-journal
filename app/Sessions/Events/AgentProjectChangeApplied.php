<?php

declare(strict_types=1);

namespace App\Sessions\Events;

use App\Http\Navigation\Contracts\ClientUpdate;
use App\Sessions\Contracts\AgentProjectEvent;

/**
 * The owner's waiting change took effect once the session it waited for left.
 */
final readonly class AgentProjectChangeApplied implements AgentProjectEvent, ClientUpdate
{
    public function __construct(
        public string $changeId,
        public string $agentId,
    ) {}
}
