<?php

declare(strict_types=1);

namespace App\Agents\Events;

use App\Agents\Contracts\AgentProjectEvent;
use App\Bus\Results\DefersUntilCommit;

/**
 * An agent kept a project with its chosen workspace mode.
 */
final readonly class AgentProjectKept implements AgentProjectEvent
{
    use DefersUntilCommit;

    public function __construct(public string $agentId, public string $projectId) {}
}
