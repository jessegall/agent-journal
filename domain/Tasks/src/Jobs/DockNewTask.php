<?php

declare(strict_types=1);

namespace Domain\Tasks\Jobs;

use App\Engine\Bus\Contracts\DisplayOnly;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\ChatApi;
use Domain\Core\Agents\Contracts\CurrentInbox;
use Domain\Tasks\Docking\DockableTask;

/**
 * Docks a new task in the chat its writer works in.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class DockNewTask implements DisplayOnly, Job
{
    public function __construct(public string $taskId) {}

    /**
     * Offers the task; nothing for a writer that works in no chat.
     */
    public function handle(ChatApi $chat, CurrentInbox $currentInbox): void
    {
        foreach ($currentInbox->id() as $inboxId) {
            $chat->dock($inboxId, new DockableTask($this->taskId));
        }
    }
}
