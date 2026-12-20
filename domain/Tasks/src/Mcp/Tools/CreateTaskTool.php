<?php

declare(strict_types=1);

namespace Domain\Tasks\Mcp\Tools;

use App\Mcp\CommandTool;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('tasks_create')]
#[Description('tasks.mcp.tools.create.description')]
final class CreateTaskTool extends CommandTool
{
    protected string $command = CreateTaskCommand::class;

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'title' => $schema->string()->description(__('tasks.mcp.tools.create.title.description'))->required(),
            'brief' => $schema->string()->description(__('tasks.mcp.tools.create.brief.description'))->required(),
        ];
    }
}
