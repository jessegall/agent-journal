<?php

declare(strict_types=1);

namespace Domain\Tasks\Mcp\Tools;

use App\Mcp\Attributes\UseWords;
use App\Mcp\CommandTool;
use Domain\Tasks\Commands\CreateTaskLog\CreateTaskLogCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('task_logs_create')]
#[Description('tasks.mcp.tools.create_log.description')]
#[UseWords('tasks.mcp.tools.create_log.done')]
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
