<?php

declare(strict_types=1);

namespace App\Agents\Events;

use App\Agents\Contracts\Work\AgentFocusEvent;
use App\Bus\Results\DefersUntilCommit;

/**
 * An agent's focus moved to the record named.
 */
final readonly class AgentFocusMoved implements AgentEvent, AgentFocusEvent
{
    use DefersUntilCommit;

    public function __construct(
        public string $agentId,
        public string $focusedType,
        public string $focusedId,
    ) {}
}
