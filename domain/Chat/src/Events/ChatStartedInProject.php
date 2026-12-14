<?php

declare(strict_types=1);

namespace Domain\Chat\Events;

use App\Engine\Projects\Enums\FolderMode;

/**
 * A chat was started with an agent that works in a project, in the folder you chose for it.
 */
final readonly class ChatStartedInProject implements ChatStartEvent
{
    public function __construct(
        public string $inboxId,
        public string $agentActorId,
        public string $projectId,
        public FolderMode $folderMode,
    ) {}
}
