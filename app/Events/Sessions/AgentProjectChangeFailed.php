<?php

declare(strict_types=1);

namespace App\Events\Sessions;

use App\Navigation\Contracts\ClientUpdate;

final readonly class AgentProjectChangeFailed implements ClientUpdate, SessionEvent
{
    public function __construct(
        public string $changeId,
        public string $agentId,
        public string $reason,
    ) {}
}
