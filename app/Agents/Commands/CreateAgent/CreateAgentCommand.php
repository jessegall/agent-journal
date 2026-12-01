<?php

declare(strict_types=1);

namespace App\Agents\Commands\CreateAgent;

use App\Agents\Enums\AccessType;
use App\Agents\Enums\AgentPlace;
use App\Agents\Enums\ProjectAccess;
use App\Attributes\Commands\Authorize;
use App\Policies\AgentPolicy;
use App\Projects\Contracts\ProjectCommand;
use App\Projects\Values\NoProject;
use App\Projects\Values\ProjectWorkspace;
use App\Support\ActorReference;
use App\Support\Command;
use App\Values\ProjectOwner;
use Spatie\LaravelData\Attributes\Validation\Required;

/**
 * Creates a named agent with its starting profile and chosen workspace, and answers its actor.
 *
 * @extends Command<ActorReference>
 */
#[Authorize(AgentPolicy::class, AccessType::Create)]
final readonly class CreateAgentCommand extends Command implements ProjectCommand
{
    public function __construct(
        #[Required]
        public string $name,
        public string $profileKey,
        public ProjectWorkspace|NoProject $workspace,
        public ProjectAccess $access = ProjectAccess::Writable,
        public AgentPlace $place = AgentPlace::Container,
    ) {}

    public function owner(): ProjectOwner
    {
        if ($this->workspace instanceof NoProject) {
            return ProjectOwner::global();
        }

        return ProjectOwner::ofProject($this->workspace->projectId);
    }
}
