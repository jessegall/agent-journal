<?php

declare(strict_types=1);

namespace App\Projects\Commands\ChangeAgentProjects;

use App\Agents\Data\AgentProjectSetData;
use App\Agents\Enums\AccessType;
use App\Agents\Policies\AgentPolicy;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\RetainedActorRequestKey;
use App\Bus\Command;

/**
 * @extends Command<null>
 */
#[RetainedActorRequestKey]
#[Authorize(AgentPolicy::class, AccessType::Edit)]
final readonly class ChangeAgentProjectsCommand extends Command
{
    public function __construct(
        public string $agentId,
        public int $readAtRevision,
        public AgentProjectSetData $projects,
    ) {}
}
