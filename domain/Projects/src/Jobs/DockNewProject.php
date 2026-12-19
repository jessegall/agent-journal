<?php

declare(strict_types=1);

namespace Domain\Projects\Jobs;

use App\Engine\Bus\Contracts\DisplayOnly;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\ChatApi;
use Domain\Core\Agents\Contracts\CurrentInbox;
use Domain\Projects\Docking\DockableProject;

/**
 * Offers a new project to the dock of its maker's chat.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class DockNewProject implements DisplayOnly, Job
{
    public function __construct(public string $projectId) {}

    /**
     * Offers the project; nothing for a maker that works in no chat.
     */
    public function handle(ChatApi $chat, CurrentInbox $currentInbox): void
    {
        $dockable = new DockableProject($this->projectId);

        foreach ($currentInbox->id() as $inboxId) {
            $chat->dock($inboxId, $dockable);
        }
    }
}
