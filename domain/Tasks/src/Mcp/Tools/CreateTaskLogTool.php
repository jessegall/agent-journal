<?php

declare(strict_types=1);

namespace Domain\Tasks\Mcp\Tools;

use App\Mcp\CommandTool;
use App\Mcp\Contracts\LabelledTool;
use Domain\Tasks\Commands\CreateTaskLog\CreateTaskLogCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

#[Description('tasks.mcp.tools.create_log.description')]
final class CreateTaskLogTool extends CommandTool implements LabelledTool
{
    protected string $name = 'task_logs_create';

    protected string $command = CreateTaskLogCommand::class;

    #[Override]
    public function label(): string
    {
        return __('tasks.mcp.tools.create_log.label');
    }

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
