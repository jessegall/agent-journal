<?php

declare(strict_types=1);

namespace Domain\Tasks\Mcp\Tools;

use App\Mcp\CommandTool;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

#[Description('Creates an open task with the next task number.')]
final class CreateTaskTool extends CommandTool
{
    protected string $name = 'tasks_create';

    protected string $command = CreateTaskCommand::class;

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'title' => $schema->string()->description('What the task is, in one line.')->required(),
            'brief' => $schema->string()->description('What to do and when it is done.')->required(),
        ];
    }
}
