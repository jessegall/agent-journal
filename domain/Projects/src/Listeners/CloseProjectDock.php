<?php

declare(strict_types=1);

namespace Domain\Projects\Listeners;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use Domain\Chat\ChatApi;
use Domain\Chat\ChatDomain;
use Domain\Projects\Events\ProjectDeleted;
use Domain\Projects\Models\Project;

/**
 * Closes the cards of a deleted project in every chat.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class CloseProjectDock
{
    public function __construct(private ChatApi $chat) {}

    /**
     * Closes every card of the project.
     */
    public function handle(ProjectDeleted $deleted): void
    {
        $record = RecordReference::to(Project::class, $deleted->projectId);

        $this->chat->closeDock($record);
    }
}
