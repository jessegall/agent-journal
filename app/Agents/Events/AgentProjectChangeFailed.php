<?php

declare(strict_types=1);

namespace App\Agents\Events;

use App\Agents\Contracts\AgentProjectEvent;
use App\Http\Navigation\Contracts\ClientUpdate;

final readonly class AgentProjectChangeFailed implements AgentProjectEvent, ClientUpdate
{
    public function __construct(
        public string $changeId,
        public string $agentId,
        public string $reason,
    ) {}
}
