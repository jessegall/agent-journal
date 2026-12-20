<?php

declare(strict_types=1);

namespace Domain\Tasks\Jobs;

use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\ChatApi;
use Domain\Tasks\Models\Task;

/**
 * Takes a deleted task out of every dock.
 */
#[DisplayOnly]
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class UndockTask implements Job
{
    public function __construct(public string $taskId) {}

    /**
     * Closes the task's card wherever it is docked.
     */
    public function handle(ChatApi $chat): void
    {
        $chat->undock(RecordReference::to(Task::class, $this->taskId));
    }
}
