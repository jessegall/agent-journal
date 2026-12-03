<?php

declare(strict_types=1);

namespace App\Agents\Events;

use App\Bus\Results\DefersUntilCommit;

/**
 * An agent's tool call fell out of its rolling log of the newest calls.
 */
final readonly class AgentToolCallDropped implements AgentEvent
{
    use DefersUntilCommit;

    public function __construct(public string $callId, public string $agentId) {}
}
