<?php

declare(strict_types=1);

namespace Domain\Tasks\Mcp\Tools;

use App\Mcp\CommandTool;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Enums\TaskStatus;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

#[Description('tasks.mcp.tools.update.description')]
final class UpdateTaskTool extends CommandTool
{
    protected string $name = 'tasks_update';

    protected string $command = UpdateTaskCommand::class;

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'task' => $schema->string()->description(__('tasks.mcp.tools.update.task.description'))->required(),
            'title' => $schema->string()->description(__('tasks.mcp.tools.update.title.description')),
            'brief' => $schema->string()->description(__('tasks.mcp.tools.update.brief.description')),
            'status' => $schema->string()->enum(TaskStatus::class)->description(__('tasks.mcp.tools.update.status.description')),
            'outcome' => $schema->string()->description(__('tasks.mcp.tools.update.outcome.description')),
        ];
    }
}
