<?php

declare(strict_types=1);

namespace Domain\Tasks\Mcp\Tools;

use App\Mcp\CommandTool;
use App\Mcp\Contracts\LabelledTool;
use Domain\Tasks\Commands\CreateTaskLog\CreateTaskLogCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

#[Description('Writes a log line on a task.')]
final class CreateTaskLogTool extends CommandTool implements LabelledTool
{
    protected string $name = 'task_logs_create';

    protected string $command = CreateTaskLogCommand::class;

    #[Override]
    public function label(): string
    {
        return 'Logged on a task';
    }

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'task' => $schema->string()->description('The id of the task.')->required(),
            'text' => $schema->string()->description('Where the work stands.')->required(),
            'important' => $schema->boolean()->description('Whether the work differs from what the task asked.'),
        ];
    }
}
