<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Pages;

use Domain\Tasks\Http\Layouts\TasksPageLayout;
use Domain\Tasks\Models\TaskLog;
use Illuminate\Http\Request;

/**
 * One task beside the list, with its log. Opening it changes nothing.
 */
final class TaskShowPage extends TasksPageLayout
{
    protected function selectedKey(Request $request): string|null
    {
        return $this->taskId($request);
    }

    protected function props(Request $request): array
    {
        $task = $this->tasks->findOrFail($this->taskId($request));
        $logs = $this->tasks->logsOf($task)->map(static fn (TaskLog $log) => $log->asResource());

        return [
            'target' => $task->asResource(),
            'logs' => $logs->all(),
        ];
    }

    /**
     * The id of the task in the address.
     */
    private function taskId(Request $request): string
    {
        return (string) $request->route('task');
    }
}
