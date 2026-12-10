<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Commands\ChangeAgentProjects;

use App\Agents\Data\AgentProjectSetData;
use App\Deprecated\Bus\Attributes\RetainedActorRequestKey;
use App\Deprecated\Projects\ProjectCommand;

/**
 * @extends ProjectCommand<null>
 *
 * @deprecated
 */
#[RetainedActorRequestKey]
final readonly class ChangeAgentProjectsCommand extends ProjectCommand
{
    public function __construct(
        public string $agentId,
        public AgentProjectSetData $projects,
        public int $readAtRevision,
    ) {}
}
