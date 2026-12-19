<?php

declare(strict_types=1);

namespace Domain\Tasks\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Scripts\Attributes\Help;
use Domain\Scripts\ScriptsDomain;
use Domain\Tasks\Models\Task;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * What a script reads as event when a task is created.
 */
#[RequiresOptionalDomain(ScriptsDomain::class)]
final class TaskCreatedPayload extends JournalDto
{
    public function __construct(
        #[Help('tasks.scripting.task_created_payload.number')]
        public readonly int $number,
        #[Help('tasks.scripting.task_created_payload.title')]
        public readonly string $title,
        #[Ulid]
        #[Help('tasks.scripting.task_created_payload.author_id')]
        public readonly string $authorId,
        #[Help('tasks.scripting.task_created_payload.status')]
        public readonly string $status,
    ) {}

    /**
     * The values of the task.
     */
    public static function fromTask(Task $task): self
    {
        return new self($task->number, $task->title, $task->actor_id, $task->status->value);
    }
}
