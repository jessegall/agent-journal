<?php

declare(strict_types=1);

namespace Domain\Projects\Listeners;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Chat\ChatApi;
use Domain\Chat\ChatDomain;
use Domain\Core\Agents\CurrentInbox;
use Domain\Projects\Docking\DockableProject;
use Domain\Projects\Events\ProjectCreated;

/**
 * Docks a new project in the chat the agent that made it works in.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class DockProject
{
    public function __construct(private ChatApi $chat, private CurrentInbox $currentInbox) {}

    /**
     * Offers the project to the dock of the agent's chat; nothing for a maker that works in no chat.
     */
    public function handle(ProjectCreated $created): void
    {
        $dockable = new DockableProject($created->projectId);

        foreach ($this->currentInbox->id() as $inboxId) {
            $this->chat->dock($inboxId, $dockable);
        }
    }
}
