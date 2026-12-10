<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\EditTask;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use Domain\Tasks\Policies\TaskPolicy;
use Domain\Tasks\TaskCommand;

/**
 * Gives a task a new title, brief or both, refused when the task moved past the revision the caller read; answers the
 * new revision. A title or brief left out stays as it is.
 *
 * @extends TaskCommand<int>
 */
#[Authorize(TaskPolicy::class, AccessType::Update)]
final readonly class EditTaskCommand extends TaskCommand
{
    public function __construct(
        public string $taskId,
        public int $expectedRevision,
        public string|null $title = null,
        public string|null $brief = null,
    ) {}
}
