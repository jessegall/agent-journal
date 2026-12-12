<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ToolCommands;

use App\Engine\Bus\Command;
use App\Mcp\CommandTool;
use Domain\Tasks\Commands\DeleteTask\DeleteTaskCommand;
use Domain\Tasks\Models\Task;
use Laravel\Mcp\Request;

final class CloseTaskTool extends CommandTool
{
    protected string $name = 'tasks_close';
    protected string $command = DeleteTaskCommand::class;

    /**
     * The command that deletes the task of the number.
     */
    protected function commandFor(Request $request): Command
    {
        $task = Task::query()->ofNumber($request->integer('number'))->firstOrFail();

        return new DeleteTaskCommand($task->id);
    }
}
