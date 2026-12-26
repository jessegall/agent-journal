<?php

declare(strict_types=1);

namespace Domain\Tasks\Mcp\Tools;

use App\Mcp\Attributes\UseWords;
use App\Mcp\Attributes\WholeOutput;
use App\Mcp\CommandTool;
use Domain\Tasks\Commands\ReadTask\ReadTaskCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/**
 * One task as an agent works from it: its brief, where it stands, all that was written about it and the next step.
 */
#[WholeOutput]
#[Name('task_overview')]
#[UseWords('tasks.mcp.tools.overview.done')]
#[Description('tasks.mcp.tools.overview.description')]
final class TaskOverviewTool extends CommandTool
{
    protected string $command = ReadTaskCommand::class;

    /**
     * The task to read.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return ['task' => $schema->string()->description(__('tasks.mcp.tools.overview.task.description'))->required()];
    }
}
