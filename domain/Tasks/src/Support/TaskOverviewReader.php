<?php

declare(strict_types=1);

namespace Domain\Tasks\Support;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Attributes\KeyedByName;
use App\Engine\Records\RecordReference;
use App\Mcp\OverviewFieldsReader;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskLog;
use Illuminate\Container\Attributes\Scoped;

/**
 * Reads all there is to know of a task to work on it: its brief, where it stands, and every message, comment and log
 * line, whole.
 */
#[Scoped]
final readonly class TaskOverviewReader
{
    public function __construct(private ActorNameReader $names, private OverviewFieldsReader $fields) {}

    /**
     * The task with everything written about it, the oldest first.
     *
     * @param  string  $taskId
     * @return array<string, mixed>
     */
    #[KeyedByName('the name of each part of the overview')]
    public function overviewOf(string $taskId): array
    {
        $task = Task::offeredQuery()->findOrFail($taskId);
        $record = RecordReference::to(Task::class, $task->id);

        return [
            'task' => $record->toText(),
            'number' => $task->number,
            'title' => $task->title,
            'status' => $task->status->value,
            'holder' => $task->holderName(),
            'project' => $task->project_id->getOrElse(null),
            'projectName' => $task->projectName(),
            'priority' => $task->priorityThatCounts(),
            'complexity' => $task->complexity->getOrElse(null),
            'brief' => $task->brief->getOrElse(''),
            'outcome' => $task->outcome->getOrElse(null),
            ...$this->fields->fieldsOf($record),
            'logs' => $this->logsOf($task),
            'next' => __('tasks.mcp.tools.overview.next.'.$task->status->value),
        ];
    }

    /**
     * Every line of the task's log.
     *
     * @param  Task  $task
     * @return list<array<string, mixed>>
     */
    private function logsOf(Task $task): array
    {
        $logs = $task->logsInOrder()->orderBy('id')->inParts()->collect();
        $names = $this->names->namesOfOwners($logs);

        return $logs->map(static fn (TaskLog $log): array => [
            'number' => $log->number,
            'from' => $names[$log->actor_id],
            'at' => $log->created_at,
            'text' => $log->text,
            'isImportant' => $log->is_important,
        ])->values()->all();
    }
}
