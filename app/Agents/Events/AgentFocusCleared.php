<?php

declare(strict_types=1);

namespace App\Agents\Events;

use App\Agents\Contracts\Work\AgentFocusEvent;
use App\Sessions\Events\SessionEvent;

/**
 * An agent's focus on the record named was taken away.
 */
final readonly class AgentFocusCleared implements AgentFocusEvent, SessionEvent
{
    public function __construct(
        public string $agentId,
        public string $focusedType,
        public string $focusedId,
    ) {}
}
