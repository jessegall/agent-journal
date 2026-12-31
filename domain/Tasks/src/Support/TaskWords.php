<?php

declare(strict_types=1);

namespace Domain\Tasks\Support;

use Domain\Core\Agents\Contracts\WordsSource;
use Domain\Tasks\Models\Task;
use Override;

/**
 * Gives where the words of the tasks an agent has to do came from.
 */
final readonly class TaskWords implements WordsSource
{
    /**
     * The most tasks looked at, the newest first.
     */
    private const int MOST_TASKS = 200;

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function subjectsHeldBy(string $actorId): array
    {
        $tasks = Task::query()->heldBy($actorId)->notEnded()->latest('id')->limit(self::MOST_TASKS)->get();

        return array_values(array_unique($tasks->flatMap(static fn (Task $task): array => $task->work_subjects)->all()));
    }
}
