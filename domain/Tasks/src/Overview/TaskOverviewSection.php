<?php

declare(strict_types=1);

namespace Domain\Tasks\Overview;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Overview\Contracts\OverviewSection;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Models\Task;
use Override;

/**
 * The tasks an agent still has to end in its overview: those in hand first, then those it can take next.
 */
final readonly class TaskOverviewSection implements OverviewSection
{
    /**
     * The most tasks of one status the overview names.
     */
    private const int TASKS_PER_STATUS_LIMIT = 20;

    #[Override]
    public function heading(): string
    {
        return __('tasks.overview.heading');
    }

    #[Override]
    public function linesFor(Actor $actor): array
    {
        $lines = [];

        foreach ([TaskStatus::Started, TaskStatus::Blocked, TaskStatus::Testing, TaskStatus::Open] as $status) {
            $tasks = Task::query()->ownedBy($actor->actorId())->withStatuses($status)->lowestNumberFirst()
                ->limit(self::TASKS_PER_STATUS_LIMIT)
                ->get();

            foreach ($tasks as $task) {
                $lines[] = self::lineOf($task);
            }
        }

        return $lines;
    }

    /**
     * The line that shows the task.
     */
    private static function lineOf(Task $task): string
    {
        return __('tasks.overview.task', [
            'id' => $task->id,
            'number' => $task->number,
            'status' => $task->status->label(),
            'title' => $task->title,
        ]);
    }
}
