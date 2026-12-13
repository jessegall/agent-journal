<?php

declare(strict_types=1);

namespace Domain\Tasks\Mcp\Tools;

use App\Mcp\CommandTool;
use Domain\Tasks\Commands\DeleteTask\DeleteTaskCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

#[Description('tasks.mcp.tools.delete.description')]
final class DeleteTaskTool extends CommandTool
{
    protected string $name = 'tasks_delete';

    protected string $command = DeleteTaskCommand::class;

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'task' => $schema->string()->description(__('tasks.mcp.tools.delete.task.description'))->required(),
        ];
    }
}
