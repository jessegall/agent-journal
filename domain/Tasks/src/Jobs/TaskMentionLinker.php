<?php

declare(strict_types=1);

namespace Domain\Tasks\Jobs;

use App\Engine\Bus\Contracts\Job;
use App\Engine\Records\RecordReference;
use Domain\Core\Inboxes\Contracts\NamedRecordLinker;
use Domain\Tasks\Models\Task;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Links each record the brief or the outcome of a task names to the task.
 */
final readonly class TaskMentionLinker implements Job, ShouldQueue
{
    public function __construct(public string $taskId) {}

    /**
     * Links the records; nothing for a task that is gone.
     */
    public function handle(NamedRecordLinker $mentions): void
    {
        foreach (Task::query()->whereKey($this->taskId)->option() as $task) {
            $holder = RecordReference::to(Task::class, $task->id);

            foreach ([$task->brief, $task->outcome] as $text) {
                foreach ($text as $words) {
                    $mentions->linkNamedIn($words, [$holder]);
                }
            }
        }
    }
}
