<?php

declare(strict_types=1);

namespace Domain\Tasks\Mcp\Tools;

use App\Bus\Attributes\DispatchesCommand;
use App\Mcp\Data\ToolResult;
use App\Mcp\Support\ToolArgumentSet;
use App\Mcp\Tools\JournalWriteTool;
use Domain\Tasks\Commands\AbandonTaskDependency\AbandonTaskDependencyCommand;
use Domain\Tasks\Support\Mcp\TaskReadResult;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use PhpOption\Option;

/**
 * @deprecated
 */
#[IsIdempotent]
#[IsDestructive]
#[Name('tasks_abandon_dependency')]
#[Description('Drop your own wait to start a task.')]
#[DispatchesCommand(AbandonTaskDependencyCommand::class)]
final class AbandonTaskDependencyTool extends JournalWriteTool
{
    protected function writeSchema(JsonSchema $schema): array
    {
        return [
            TaskReadResult::ID_ARGUMENT => $this->recordIdArgument($schema),
            'wait_id' => $this->recordIdArgument($schema),
        ];
    }

    protected function command(ToolArgumentSet $arguments): AbandonTaskDependencyCommand
    {
        $taskId = $arguments->ulid(TaskReadResult::ID_ARGUMENT);
        $waitId = $arguments->ulid('wait_id');

        return new AbandonTaskDependencyCommand(
            taskId: $taskId,
            waitId: $waitId,
        );
    }

    /** @param  Option<mixed>  $replied */
    protected function present(Option $replied): ToolResult
    {
        return ToolResult::succeeded(['abandoned' => true]);
    }
}
