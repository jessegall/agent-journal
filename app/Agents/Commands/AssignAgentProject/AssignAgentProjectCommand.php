<?php

declare(strict_types=1);

namespace App\Agents\Commands\AssignAgentProject;

use App\Agents\Enums\AccessType;
use App\Agents\Values\AgentProjectReceipt;
use App\Attributes\Commands\Authorize;
use App\Attributes\Commands\RetainedActorRequestKey;
use App\Policies\AgentCleanupPolicy;
use App\Projects\Values\CurrentPlacement;
use App\Projects\Values\ProjectWorkspace;
use App\Support\Command;

/**
 * @extends Command<AgentProjectReceipt>
 */
#[RetainedActorRequestKey(answerDays: 30)]
#[Authorize(AgentCleanupPolicy::class, AccessType::Edit)]
final readonly class AssignAgentProjectCommand extends Command
{
    public function __construct(
        public string $agentId,
        public ProjectWorkspace|CurrentPlacement $workspace,
        public int $seenRevision,
        public string|null $seenChangeId,
    ) {}
}
