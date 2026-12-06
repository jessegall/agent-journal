<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\RecordTaskStartWait;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use Domain\Tasks\Policies\TaskPolicy;
use Domain\Tasks\ReadsTaskTarget;
use Domain\Tasks\TaskCommand;
use Domain\Tasks\TaskTarget;

/**
 * Keeps an agent's wait to start a task after its start was refused on unfinished prerequisites; it needs the same
 * right as the start it follows.
 *
 * @extends TaskCommand<null>
 */
#[Authorize(TaskPolicy::class, AccessType::StartTaskRun)]
final readonly class RecordTaskStartWaitCommand extends TaskCommand implements TaskTarget
{
    use ReadsTaskTarget;

    public function __construct(public string $taskId) {}

}
