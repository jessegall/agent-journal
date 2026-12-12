<?php

declare(strict_types=1);

namespace Domain\Tasks\Mcp\Tools;

use App\Mcp\CommandTool;
use Domain\Tasks\Commands\DeleteTask\DeleteTaskCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Deletes a task with its log.')]
final class DeleteTaskTool extends CommandTool
{
    protected string $name = 'tasks_delete';

    protected string $command = DeleteTaskCommand::class;

    /**
     * The arguments the tool takes.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'task' => $schema->string()->description('The id of the task.')->required(),
        ];
    }
}
