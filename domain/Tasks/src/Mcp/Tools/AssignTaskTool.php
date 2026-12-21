<?php

declare(strict_types=1);

namespace Domain\Tasks\Mcp\Tools;

use App\Mcp\Attributes\UseWords;
use App\Mcp\CommandTool;
use Domain\Tasks\Commands\AssignTask\AssignTaskCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('tasks_assign')]
#[Description('tasks.mcp.tools.assign.description')]
#[UseWords('tasks.mcp.tools.assign.done')]
final class AssignTaskTool extends CommandTool
{
    protected string $command = AssignTaskCommand::class;

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'task' => $schema->string()->description(__('tasks.mcp.tools.assign.task.description'))->required(),
            'holder' => $schema->string()->description(__('tasks.mcp.tools.assign.holder.description'))->required(),
        ];
    }
}
