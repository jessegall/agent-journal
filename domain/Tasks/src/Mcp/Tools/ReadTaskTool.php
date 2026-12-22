<?php

declare(strict_types=1);

namespace Domain\Tasks\Mcp\Tools;

use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Mcp\JournalTool;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskLog;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/**
 * One task as an agent works from it: its brief, where it stands, its newest log lines and the next step.
 */
#[Name('tasks_read')]
#[Description('tasks.mcp.tools.read.description')]
final class ReadTaskTool extends JournalTool
{
    /**
     * The most log lines it gives, the newest.
     */
    private const int LOGS_LIMIT = 10;

    /**
     * Gives the task by its id.
     */
    public function handle(Request $request, RecordTypeRegistry $records): Response
    {
        $taskId = $records->idOf(Task::class, $request->string('task')->toString());
        $task = Task::offeredQuery()->findOrFail($taskId);
        $logs = $task->logs()->orderByDesc('number')->limit(self::LOGS_LIMIT)->get()->reverse()->values();

        return Response::json([
            'task' => "task:{$task->id}",
            'number' => $task->number,
            'title' => $task->title,
            'status' => $task->status->value,
            'project' => $task->project_id->getOrElse(null),
            'priority' => $task->priority,
            'complexity' => $task->complexity->getOrElse(null),
            'brief' => $task->brief->getOrElse(''),
            'outcome' => $task->outcome->getOrElse(null),
            'logs' => $logs->map(static fn (TaskLog $log): array => [
                'number' => $log->number,
                'text' => $log->text,
                'isImportant' => $log->is_important,
            ])->all(),
            'olderLogs' => max(0, $task->logs()->count() - self::LOGS_LIMIT),
            'next' => __('tasks.mcp.tools.read.next.'.$task->status->value),
        ]);
    }

    /**
     * The task to read.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'task' => $schema->string()->description(__('tasks.mcp.tools.read.task.description'))->required(),
        ];
    }
}
