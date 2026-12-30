<?php

declare(strict_types=1);

namespace Domain\Chat\Events;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Projects\Contracts\WorkspaceMode;

/**
 * A chat was started with an agent that works in a project, in the folder chosen for it.
 */
final readonly class ChatStartedInProject implements ChatStartEvent
{
    /**
     * @param  string  $inboxId
     * @param  string  $agentActorId
     * @param  string  $project  the project by the value of its choice
     * @param  Option<string>  $folder  the folder by its value, as the project offered it; none for its usual one
     * @param  bool  $isRepositoryOpened  whether the agents may use the repository of the project
     * @param  bool  $hasSeparatePreparation  whether the conversation already arranged its project copy
     * @param  Option<WorkspaceMode>  $workspace
     */
    public function __construct(
        public string $inboxId,
        public string $agentActorId,
        public string $project,
        public Option $folder = new None(),
        public bool $isRepositoryOpened = true,
        public bool $hasSeparatePreparation = false,
        public Option $workspace = new None(),
    ) {}
}
