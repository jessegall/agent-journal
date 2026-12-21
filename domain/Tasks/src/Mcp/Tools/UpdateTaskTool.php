<?php

declare(strict_types=1);

namespace Domain\Tasks\Mcp\Tools;

use App\Mcp\CommandTool;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Enums\TaskPriority;
use Domain\Tasks\Enums\TaskStatus;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('tasks_update')]
#[Description('tasks.mcp.tools.update.description')]
final class UpdateTaskTool extends CommandTool
{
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
            'status' => $schema->string()
                ->enum(TaskStatus::class)
                ->description(__('tasks.mcp.tools.update.status.description')),
            'outcome' => $schema->string()->description(__('tasks.mcp.tools.update.outcome.description')),
            'priority' => $schema->integer()
                ->min(TaskPriority::LOWEST)
                ->max(TaskPriority::HIGHEST)
                ->description(__('tasks.mcp.tools.create.priority.description')),
            'complexity' => $schema->integer()->min(1)->max(5)->description(__('tasks.mcp.tools.create.complexity.description')),
        ];
    }
}
