<?php

declare(strict_types=1);

namespace App\Agents\Events;

use App\Agents\Contracts\AgentProjectEvent;
use App\Bus\Results\DefersUntilCommit;

/**
 * An agent stopped working in a project.
 */
final readonly class AgentProjectLeft implements AgentProjectEvent
{
    use DefersUntilCommit;

    public function __construct(public string $agentId, public string $projectId) {}
}
