<?php

declare(strict_types=1);

namespace App\Agents\Events;

use App\Bus\Results\DefersUntilCommit;

/**
 * The agent has a new selection for its next start.
 */
final readonly class AgentStartChoiceMade implements AgentEvent
{
    use DefersUntilCommit;

    public function __construct(public string $agentId) {}
}
