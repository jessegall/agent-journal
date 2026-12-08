<?php

declare(strict_types=1);

namespace App\Agents\Events;

use App\Agents\Contracts\AgentProjectEvent;

/**
 * An agent stopped working in a project.
 */
final readonly class AgentProjectLeft implements AgentProjectEvent
{
    public function __construct(public string $agentId, public string $projectId) {}
}
