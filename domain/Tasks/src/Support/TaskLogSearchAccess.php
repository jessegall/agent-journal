<?php

declare(strict_types=1);

namespace Domain\Tasks\Support;

use App\Search\Data\OpenAction;
use App\Search\Data\RecordLocation;
use App\Search\ReadToolSearchAccess;
use Domain\Tasks\Support\Mcp\TaskLogReadResult;
use Domain\Tasks\Support\Mcp\TaskReadResult;

/**
 * Who may search task log lines: whoever may read the parent task, an agent through tasks_read for that task. A
 * line opens through tasks_log_read, which asks the same read of its task again before it shows the line.
 *
 * @deprecated
 */
final readonly class TaskLogSearchAccess extends ReadToolSearchAccess
{
    public function openAction(string $recordId, RecordLocation|null $location = null): OpenAction
    {
        if ($location === null) {
            return parent::openAction($recordId);
        }

        return new OpenAction(TaskLogReadResult::TOOL, [
            TaskReadResult::ID_ARGUMENT => $recordId,
            TaskLogReadResult::ENTRY_ARGUMENT => $location->id,
        ]);
    }

    protected function readName(): string
    {
        return TaskReadResult::TOOL;
    }

    protected function idArgument(): string
    {
        return TaskReadResult::ID_ARGUMENT;
    }

    /**
     * A log line opens the inspector on its Logs tab at that line.
     */
    public function pagePath(RecordLocation|null $location = null): string
    {
        if ($location === null) {
            return '';
        }

        return "/logs/{$location->id}";
    }
}
