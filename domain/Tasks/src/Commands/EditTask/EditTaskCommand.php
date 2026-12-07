<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\EditTask;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Policies\TaskPolicy;
use Domain\Tasks\TaskCommand;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\RequiredWithout;

/**
 * Gives a task a new title, brief or both, refused when the task moved past the revision the caller read; answers the
 * new revision. A title or brief left out stays as it is.
 *
 * @extends TaskCommand<int>
 */
#[HandledBy(EditTaskHandler::class)]
#[Authorize(TaskPolicy::class, AccessType::Edit)]
final readonly class EditTaskCommand extends TaskCommand
{
    public function __construct(
        public string $taskId,
        public int $expectedRevision,
        #[RequiredWithout('brief'), Max(Task::TITLE_CHARACTER_LIMIT)]
        public string|null $title = null,
        #[Max(Task::NOTE_CHARACTER_LIMIT)]
        public string|null $brief = null,
    ) {}
}
