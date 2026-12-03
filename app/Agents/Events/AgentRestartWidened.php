<?php

declare(strict_types=1);

namespace App\Agents\Events;

use App\Agents\Contracts\AgentRestartEvent;

/**
 * Another setting changed while a restart was open, and joined it or waits for the next one.
 */
final readonly class AgentRestartWidened implements AgentRestartEvent
{
    public function __construct(public string $restartId, public string $agentId) {}
}
