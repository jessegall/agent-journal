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
     * What the agent reads about the task.
     */
    public function lineFor(Task $task, string $from): string
    {
        $values = [
            'task' => $task->nameForAgents(),
            'from' => $from,
            'project' => $task->projectName(),
        ];

        return match ($this) {
            self::Given => __('tasks.prompts.given', $values),
            self::WorkOver => __('tasks.prompts.given_back', $values),
            self::Moved => __('tasks.prompts.moved', $values),
        };
    }
}
