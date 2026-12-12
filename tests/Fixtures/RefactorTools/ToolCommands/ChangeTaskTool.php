<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ToolCommands;

use App\Engine\Bus\Command;
use App\Mcp\CommandTool;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Data\UpdateTaskData;
use Laravel\Mcp\Request;

final class ChangeTaskTool extends CommandTool
{
    protected string $name = 'tasks_change';

    /**
     * The command that changes the task.
     */
    protected function commandFor(Request $request): Command
    {
        $taskId = $request->string('task')->toString();
        $data = UpdateTaskData::from($request);

        return new UpdateTaskCommand($taskId, $data);
    }
}
