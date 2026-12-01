<?php

declare(strict_types=1);

namespace App\Agents\Commands\StartNewAgent;

use App\Agents\Enums\AccessType;
use App\Agents\Enums\AgentPlace;
use App\Agents\Enums\ProjectAccess;
use App\Agents\Values\NewConversationStart;
use App\Attributes\Commands\Authorize;
use App\Attributes\Commands\RetainedActorRequestKey;
use App\Policies\AgentPolicy;
use App\Projects\Contracts\ProjectCommand;
use App\Projects\Values\NoProject;
use App\Projects\Values\ProjectWorkspace;
use App\Support\ActorReference;
use App\Support\Command;
use App\Values\ChosenAccount;
use App\Values\ProjectOwner;

/**
 * A user starts a new agent in the chosen workspace, driver, model and account; from the new agent dialog it
 * starts at once in a conversation with its first message, so a refused start leaves no agent. A repeated request
 * answers the same agent, and a changed body under its key is a conflict.
 *
 * @extends Command<ActorReference>
 */
#[RetainedActorRequestKey(answerDays: 30)]
#[Authorize(AgentPolicy::class, AccessType::Create)]
final readonly class StartNewAgentCommand extends Command implements ProjectCommand
{
    public function __construct(
        public ProjectWorkspace|NoProject $workspace,
        public string $driver,
        public string $model,
        public ChosenAccount|null $account,
        public NewConversationStart|null $conversation = null,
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
