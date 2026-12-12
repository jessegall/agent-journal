<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ToolCommands;

use App\Mcp\CommandTool;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;

final class ChangeTaskTool extends CommandTool
{
    protected string $name = 'tasks_change';

    protected string $command = UpdateTaskCommand::class;
}
