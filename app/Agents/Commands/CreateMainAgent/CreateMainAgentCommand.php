<?php

declare(strict_types=1);

namespace App\Agents\Commands\CreateMainAgent;

use App\Agents\Enums\AccessType;
use App\Agents\Values\NewConversationStart;
use App\Attributes\Commands\Authorize;
use App\Policies\AgentPolicy;
use App\Projects\Contracts\ProjectCommand;
use App\Support\ActorReference;
use App\Support\Command;
use App\Values\ChosenAccount;
use App\Values\ProjectOwner;

/**
 * A user adds another main agent of the project, named by its number, on the driver, model and account chosen here.
 * From the dialog that starts a new agent it is started at once in the same command, at the effort chosen, in a conversation named by the
 * title with the first message sent there, so a refused start leaves no agent behind. The answer is its actor.
 *
 * @extends Command<ActorReference>
 */
#[Authorize(AgentPolicy::class, AccessType::Create)]
final readonly class CreateMainAgentCommand extends Command implements ProjectCommand
{
    public function __construct(
        public string $projectId,
        public string $driver,
        public string $model,
        public ChosenAccount|null $account,
        public NewConversationStart|null $conversation = null,
    ) {}

    public function owner(): ProjectOwner
    {
        return ProjectOwner::ofProject($this->projectId);
    }
}
