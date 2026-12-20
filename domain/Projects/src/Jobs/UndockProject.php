<?php

declare(strict_types=1);

namespace Domain\Projects\Jobs;

use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\ChatApi;
use Domain\Projects\Models\Project;

/**
 * Closes every card of a deleted project in the chats.
 */
#[DisplayOnly]
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class UndockProject implements Job
{
    public function __construct(public string $projectId) {}

    /**
     * Closes the project's cards.
     */
    public function handle(ChatApi $chat): void
    {
        $record = RecordReference::to(Project::class, $this->projectId);

        $chat->undock($record);
    }
}
