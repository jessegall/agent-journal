<?php

declare(strict_types=1);

namespace Domain\Tasks\Mcp\Tools;

use App\Mcp\Attributes\UseWords;
use App\Mcp\CommandTool;
use Domain\Tasks\Commands\MoveTask\MoveTaskCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('tasks_move')]
#[UseWords('tasks.mcp.tools.move.done')]
#[Description('tasks.mcp.tools.move.description')]
final class MoveTaskTool extends CommandTool
{
    protected string $command = MoveTaskCommand::class;

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'task' => $schema->string()->description(__('tasks.mcp.tools.move.task.description'))->required(),
            'project' => $schema->string()->description(__('tasks.mcp.tools.move.project.description'))->required(),
        ];
    }
}
