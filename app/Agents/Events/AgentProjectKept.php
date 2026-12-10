<?php

declare(strict_types=1);

namespace App\Agents\Events;

use App\Agents\Contracts\AgentProjectEvent;

/**
 * An agent kept a project with its chosen workspace mode.
 *
 * @deprecated
 */
final readonly class AgentProjectKept implements AgentProjectEvent
{
    public function __construct(public string $agentId, public string $projectId) {}
}
