<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\FocusTask;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use Domain\Tasks\Policies\TaskPolicy;
use Domain\Tasks\ReadsTaskTarget;
use Domain\Tasks\TaskCommand;
use Domain\Tasks\TaskTarget;

/**
 * Puts one of the caller's started tasks in its focus, the task it works on now, taking the focus from any other, and
 * brings the task's work back on top of the caller's stack.
 *
 * @extends TaskCommand<null>
 */
#[Authorize(TaskPolicy::class, AccessType::ChangeTaskRun)]
final readonly class FocusTaskCommand extends TaskCommand implements TaskTarget
{
    use ReadsTaskTarget;

    public function __construct(public string $taskId) {}

}
