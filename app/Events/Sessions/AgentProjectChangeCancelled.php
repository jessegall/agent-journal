<?php

declare(strict_types=1);

namespace App\Events\Sessions;

use App\Navigation\Contracts\ClientUpdate;
use App\Sessions\Contracts\AgentProjectEvent;

final readonly class AgentProjectChangeCancelled implements AgentProjectEvent, ClientUpdate
{
    public function __construct(
        public string $changeId,
        public string $agentId,
    ) {}
}
