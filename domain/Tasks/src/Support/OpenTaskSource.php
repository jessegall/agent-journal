<?php

declare(strict_types=1);

namespace Domain\Tasks\Support;

use Domain\Core\Agents\Contracts\OpenWorkSource;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Models\Task;
use Override;

/**
 * Finds which agents have a task that is not done yet.
 */
final readonly class OpenTaskSource implements OpenWorkSource
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function actorIdsWithOpenWork(array $actorIds): array
    {
        return Task::query()->notEnded()->heldByAnyOf($actorIds)->holderIds()
            ->get()
            ->map(static fn (Task $task): string => $task->holder_actor_id->get())
            ->values()
            ->all();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function actorIdsWithAwaitedWork(array $actorIds): array
    {
        return Task::query()->withStatuses(TaskStatus::Blocked)->heldByAnyOf($actorIds)->has('waits')->holderIds()
            ->get()
            ->map(static fn (Task $task): string => $task->holder_actor_id->get())
            ->values()
            ->all();
    }
}
