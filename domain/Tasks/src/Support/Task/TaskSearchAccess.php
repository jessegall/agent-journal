<?php

declare(strict_types=1);

namespace Domain\Tasks\Support\Task;

use App\Search\Data\OpenAction;
use App\Search\Data\RecordLocation;
use App\Support\ReadToolSearchAccess;
use Domain\Tasks\Support\Mcp\TaskReadResult;

/**
 * Who may search tasks: an agent whose grant holds tasks_read for at least one task, limited to the tasks it holds
 * it for, and every signed-in user of the environment, who reads all its tasks. A brief excerpt opens through the
 * same read at that excerpt.
 */
final readonly class TaskSearchAccess extends ReadToolSearchAccess
{
    /**
     * The task summary through tasks_read, or for a brief excerpt the same read opened at that excerpt.
     */
    public function openAction(string $recordId, RecordLocation|null $location): OpenAction
    {
        if ($location === null) {
            return parent::openAction($recordId, null);
        }

        $arguments = [
            TaskReadResult::ID_ARGUMENT => $recordId,
            'passage' => $location->id,
        ];

        return new OpenAction(TaskReadResult::TOOL, $arguments);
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
     * A brief excerpt opens the inspector on its Brief tab at that excerpt.
     *
     * @return array<string, string>
     */
    public function pageQuery(RecordLocation|null $location): array
    {
        if ($location === null) {
            return [];
        }

        return [
            'tab' => 'brief',
            'passage' => $location->id,
        ];
    }
}
