<?php

declare(strict_types=1);

namespace Domain\Tasks\Dtos;

use App\Engine\Data\JournalDto;
use Domain\Tasks\Models\Task;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * What another domain shows of a task: its number, title, the label of its status and whether it ended.
 */
final class TaskSummary extends JournalDto
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly int $number,
        public readonly string $title,
        public readonly string $statusLabel,
        public readonly bool $hasEnded,
    ) {}

    /**
     * The summary of the task.
     */
    public static function fromTask(Task $task): self
    {
        return new self($task->id, $task->number, $task->title, $task->status->label(), $task->hasEnded());
    }
}
