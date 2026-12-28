<?php

declare(strict_types=1);

namespace Domain\Tasks\Mcp\Tools;

use App\Mcp\Attributes\AlwaysLoaded;
use App\Mcp\Attributes\UseWords;
use App\Mcp\CommandTool;
use Domain\Tasks\Commands\CreateTaskLog\CreateTaskLogCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[AlwaysLoaded]
#[Name('task_logs_create')]
#[UseWords('tasks.mcp.tools.create_log.done')]
#[Description('tasks.mcp.tools.create_log.description')]
final class CreateTaskLogTool extends CommandTool
{
    protected string $command = CreateTaskLogCommand::class;

    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'task' => $schema->string()->description(__('tasks.mcp.tools.create_log.task.description'))->required(),
            'text' => $schema->string()->description(__('tasks.mcp.tools.create_log.text.description'))->required(),
            'important' => $schema->boolean()->description(__('tasks.mcp.tools.create_log.important.description')),
        ];
    }
}
