<?php

declare(strict_types=1);

namespace App\Support;

use App\Agents\Data\AgentProjectAccessData;
use App\Agents\Data\AgentWorkspaceData;
use App\Agents\Enums\AgentAction;
use App\Agents\Enums\AgentPresence;

/**
 * One agent as Home and the chat show it: whether it is retired or runs a session, the driver, model and effort that
 * session runs on, the actions it offers now, its project and the status all its views show.
 */
final readonly class HomeAgent
{
    /**
     * @param  list<AgentAction>  $actions
     * @param  list<AgentProjectAccessData>  $projectAccess
     */
    public function __construct(
        public string $agentId,
        public string $name,
        public string $profileKey,
        public AssigneeIdentity $assignee,
        public bool $isRetired,
        public AgentPresence $presence,
        public string|null $sessionId,
        public array $actions,
        public AgentStatus $status,
        public string|null $sessionDriver = null,
        public string|null $sessionDriverLabel = null,
        public string|null $sessionModel = null,
        public string|null $sessionEffort = null,
        public AgentWorkspaceData|null $workspace = null,
        public int $projectRevision = 0,
        public array $projectAccess = [],
    ) {}
}
