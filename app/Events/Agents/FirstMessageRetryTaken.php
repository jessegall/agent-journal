<?php

declare(strict_types=1);

namespace App\Events\Agents;

use App\Agents\Contracts\FirstMessageEvent;

/**
 * The one retry of an agent's failed first message was taken.
 */
final readonly class FirstMessageRetryTaken implements AgentEvent, FirstMessageEvent
{
    public function __construct(public string $agentId) {}
}
