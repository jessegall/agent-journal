<?php

declare(strict_types=1);

namespace Domain\Tasks\Support;

use Domain\Core\Agents\Contracts\WorkTextSource;
use Domain\Tasks\Models\Task;
use Override;

/**
 * Gives the briefs of the tasks an agent has and has not finished yet.
 */
final readonly class TaskBriefSource implements WorkTextSource
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function workTextsFor(string $actorId): array
    {
        $briefs = [];

        foreach (Task::query()->notEnded()->heldBy($actorId)->get() as $task) {
            if (! $task->isBriefedBy($actorId)) {
                array_push($briefs, ...$task->brief);
            }
        }

        return $briefs;
    }
}
