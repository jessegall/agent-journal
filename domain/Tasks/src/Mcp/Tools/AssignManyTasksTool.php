<?php

declare(strict_types=1);

namespace Domain\Tasks\Mcp\Tools;

use App\Mcp\Attributes\UseWords;
use App\Mcp\CommandTool;
use Domain\Tasks\Commands\AssignManyTasks\AssignManyTasksCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('tasks_assign_many')]
#[UseWords('tasks.mcp.tools.assign_many.done')]
#[Description('tasks.mcp.tools.assign_many.description')]
final class AssignManyTasksTool extends CommandTool
{
    protected string $command = AssignManyTasksCommand::class;

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'tasks' => $schema->array()
                ->items($schema->string())
                ->description(__('tasks.mcp.tools.assign_many.tasks.description'))
                ->required(),
            'holder' => $schema->string()->description(__('tasks.mcp.tools.assign.holder.description'))->required(),
        ];
    }
}
