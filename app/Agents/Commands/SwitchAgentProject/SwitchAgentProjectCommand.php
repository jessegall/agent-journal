<?php

declare(strict_types=1);

namespace App\Agents\Commands\SwitchAgentProject;

use App\Agents\Enums\AccessType;
use App\Agents\Values\ProjectSwitched;
use App\Attributes\Commands\Authorize;
use App\Policies\AgentPolicy;
use App\Support\Command;

/**
 * The calling agent works in another of its projects from its next command on: one it holds a grant for, chosen from
 * the revision it saw. Its records and holdings stay where they are.
 *
 * @extends Command<ProjectSwitched>
 */
#[Authorize(AgentPolicy::class, AccessType::Edit)]
final readonly class SwitchAgentProjectCommand extends Command
{
    public function __construct(
        public string $projectId,
        public int $seenRevision,
    ) {}
}
