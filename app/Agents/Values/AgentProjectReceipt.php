<?php

declare(strict_types=1);

namespace App\Agents\Values;

use App\Agents\Enums\AgentProjectOutcome;
use App\Agents\Enums\ProjectAccessSetting;

/**
 * The answer to an edit of an agent's access to one project: the access the owner asked for, the access the agent
 * holds now, what came of it and whether a session of the agent ended in the same command.
 */
final readonly class AgentProjectReceipt
{
    public function __construct(
        public string $agentId,
        public string $projectId,
        public ProjectAccessSetting $desired,
        public ProjectAccessSetting $effective,
        public AgentProjectOutcome $outcome,
        public bool $hasEndedSession,
    ) {}
}
