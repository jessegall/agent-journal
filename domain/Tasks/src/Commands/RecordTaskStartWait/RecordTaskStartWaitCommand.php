<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\RecordTaskStartWait;

use App\Agents\Enums\AccessType;
use App\Attributes\Commands\Authorize;
use App\Bus\Contracts\RecordCommand;
use App\Support\Command;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Policies\TaskRunPolicy;

/**
 * Keeps an agent's wait to start a task after its start was refused on unfinished prerequisites; it needs the same
 * right as the start it follows.
 *
 * @extends Command<null>
 */
#[Authorize(TaskRunPolicy::class, AccessType::Create)]
final readonly class RecordTaskStartWaitCommand extends Command implements RecordCommand
{
    public function __construct(public string $taskId) {}

    public function subject(): Task
    {
        return Task::findForId($this->taskId);
    }
}
