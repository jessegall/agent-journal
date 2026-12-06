<?php

declare(strict_types=1);

namespace Domain\Tasks\Support\Mcp;

use App\Mcp\Data\ToolResult;
use App\Shell\Enums\ReadView;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Tasks\Contracts\TaskActivityRepository;
use Domain\Tasks\Contracts\TaskRepository;
use Domain\Tasks\Dtos\TaskLogLine;
use Domain\Tasks\Dtos\TaskLogLocation;
use Domain\Tasks\Exceptions\TaskLocationUnavailable;
use Domain\Tasks\Resolvers\TaskLogEntryResolver;

/**
 * One log line of a task, as search opened it, with the lines just before and after it. The task is read through
 * its details first, so a task the caller may not read is missing; a line the task no longer has is unavailable,
 * never answered by the task's summary.
 */
final readonly class TaskLogReadResult
{
    public const string TOOL = 'tasks_log_read';

    public const string ENTRY_ARGUMENT = 'entry_id';

    private const int CONTEXT_LINES = 3;

    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private TaskLogEntryResolver $entry,

        // ----------[ Dependencies ]----------

        private TaskRepository $tasks,
        private TaskActivityRepository $log,

    ) {}

    /**
     * @throws TaskLocationUnavailable
     */
    public function read(string $taskId, string $entryId): ToolResult
    {
        $task = $this->tasks->details($taskId, ReadView::Summary);
        $unavailable = TaskLocationUnavailable::make();
        $entry = $this->entry->forTaskWithId($taskId, $entryId)->refusing($unavailable)->one()->resolve();

        $line = $entry->line;

        return ToolResult::succeeded([
            'task_id' => $task->id,
            'number' => $task->number,
            'location' => TaskLogLocation::of($line)->label(),
            'entry' => self::lineOf($line),
            'before' => self::linesOf($this->log->logBefore($taskId, $line->sequence, self::CONTEXT_LINES)->lines),
            'after' => self::linesOf($this->log->logAfter($taskId, $line->sequence, self::CONTEXT_LINES)->lines),
        ]);
    }

    /**
     * @param  list<TaskLogLine>  $lines
     * @return list<array{entry_id: string, run_number: int, sequence: int, text: string, at: string}>
     */
    private static function linesOf(array $lines): array
    {
        return array_map(self::lineOf(...), $lines);
    }

    /**
     * @return array{entry_id: string, run_number: int, sequence: int, text: string, at: string}
     */
    private static function lineOf(TaskLogLine $line): array
    {
        return [
            'entry_id' => $line->id,
            'run_number' => $line->runNumber,
            'sequence' => $line->sequence,
            'text' => $line->text,
            'at' => $line->at->toIso8601String(),
        ];
    }
}
