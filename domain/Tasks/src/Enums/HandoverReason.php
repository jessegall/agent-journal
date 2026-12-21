<?php

declare(strict_types=1);

namespace Domain\Tasks\Enums;

/**
 * Why an agent gets a task: somebody gave it, or the work of its subagent is over.
 */
enum HandoverReason: string
{
    case Given = 'given';
    case WorkOver = 'work_over';

    /**
     * What the agent reads about the task.
     */
    public function lineFor(string $task, string $from): string
    {
        $values = [
            'task' => $task,
            'from' => $from,
        ];

        return match ($this) {
            self::Given => __('tasks.prompts.given', $values),
            self::WorkOver => __('tasks.prompts.given_back', $values),
        };
    }
}
