<?php

declare(strict_types=1);

namespace Domain\Tasks\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use Domain\Tasks\Models\Task;

/**
 * What an agent is notified of about a task it has: somebody gave it, the work of its child agent is over, or it went
 * to another project.
 */
enum TaskNews: string
{
    use ComparesSelf;
    case Given = 'given';
    case WorkOver = 'work_over';
    case Moved = 'moved';

    /**
     * What the agent reads about the task, and about those that came along with it.
     */
    public function lineFor(string $from, Task $task, Task ...$alongTasks): string
    {
        $names = array_map(static fn (Task $named): string => $named->nameForAgents(), [$task, ...$alongTasks]);
        $values = [
            'task' => implode(', ', $names),
            'from' => $from,
            'project' => $task->projectName(),
        ];

        return match ($this) {
            self::Given => trans_choice('tasks.prompts.given', count($names), $values),
            self::WorkOver => __('tasks.prompts.given_back', $values),
            self::Moved => __('tasks.prompts.moved', $values),
        };
    }
}
