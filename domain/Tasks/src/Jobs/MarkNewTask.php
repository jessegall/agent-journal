<?php

declare(strict_types=1);

namespace Domain\Tasks\Jobs;

use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Dto\RunOrigin;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\ChatApi;
use Domain\Tasks\Marks\CreatedTaskMark;
use Domain\Tasks\Mcp\Tools\CreateTaskTool;
use Domain\Tasks\Models\Task;

/**
 * Writes in the chat of the run that a task was created, with the title of the task, which opens it.
 */
#[DisplayOnly]
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class MarkNewTask implements Job
{
    /**
     * @param  string  $taskId
     * @param  Option<RunOrigin>  $origin  the run behind the request; none outside a run
     */
    public function __construct(public string $taskId, public Option $origin = new None()) {}

    /**
     * Writes the mark; nothing for a task made outside a run, or one that is gone.
     */
    public function handle(ChatApi $chat): void
    {
        foreach ($this->origin as $origin) {
            foreach (Task::query()->whereKey($this->taskId)->option() as $task) {
                $chat->mark(
                    $origin,
                    self::class,
                    CreateTaskTool::class,
                    $task->id,
                    CreatedTaskMark::KEY,
                    $task->title,
                    openedRecord: new Some(RecordReference::of($task)),
                );
            }
        }
    }
}
