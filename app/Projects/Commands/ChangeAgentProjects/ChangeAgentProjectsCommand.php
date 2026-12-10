<?php

declare(strict_types=1);

namespace App\Projects\Commands\ChangeAgentProjects;

use App\Agents\Data\AgentProjectSetData;
use App\Agents\Enums\AccessType;
use App\Agents\Policies\AgentPolicy;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\RetainedActorRequestKey;
use App\Projects\ProjectCommand;

/**
 * @extends ProjectCommand<null>
 */
#[RetainedActorRequestKey]
#[Authorize(AgentPolicy::class, AccessType::Update)]
final readonly class ChangeAgentProjectsCommand extends ProjectCommand
{
    public function __construct(
        public string $agentId,
        public AgentProjectSetData $projects,
        public int $readAtRevision,
    ) {}
}
