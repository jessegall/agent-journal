<?php

declare(strict_types=1);

namespace Domain\Tasks\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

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
    case Opened = 'opened';
    case Next = 'next';
    case StillStarted = 'still_started';

    /**
     * Whether the journal reports it, so that it counts also when the agent caused it.
     */
    public function isFromJournal(): bool
    {
        return $this === self::Opened || $this === self::Next || $this === self::StillStarted;
    }

    /**
     * What the agent reads about the task, and about those that came along with it.
     */
    public function promptFor(string $from, string $project, string $name, string ...$alongNames): string
    {
        $names = [$name, ...$alongNames];

        $values = [
            'task' => implode(', ', $names),
            'from' => $from,
            'project' => $project,
        ];

        return match ($this) {
            self::Given => trans_choice('tasks.prompts.given', count($names), $values),
            self::WorkOver => __('tasks.prompts.given_back', $values),
            self::Moved => __('tasks.prompts.moved', $values),
            self::Opened => __('tasks.prompts.opened', $values),
            self::Next => __('tasks.prompts.handed', $values),
            self::StillStarted => __('tasks.prompts.still_started', ['named' => $values['task']]),
        };
    }
}
