<?php

declare(strict_types=1);

namespace Domain\Tasks\Mcp\Tools;

use App\Bus\Attributes\DispatchesCommand;
use App\Mcp\Data\ToolResult;
use App\Mcp\Support\ToolArgumentSet;
use App\Mcp\Tools\JournalWriteTool;
use Domain\Tasks\Commands\AbandonTaskDependency\AbandonTaskDependencyCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use PhpOption\Option;

#[Name('tasks_abandon_dependency')]
#[IsIdempotent]
#[IsDestructive]
#[DispatchesCommand(AbandonTaskDependencyCommand::class)]
#[Description('Drop your own wait to start a task.')]
final class AbandonTaskDependencyTool extends JournalWriteTool
{
    protected function writeSchema(JsonSchema $schema): array
    {
        return [
            'wait_id' => $this->recordIdArgument($schema),
        ];
    }

    protected function command(ToolArgumentSet $arguments): AbandonTaskDependencyCommand
    {
        return new AbandonTaskDependencyCommand(
            waitId: $arguments->ulid('wait_id'),
        );
    }

    /** @param  Option<mixed>  $replied */
    protected function present(Option $replied): ToolResult
    {
        return ToolResult::succeeded(['abandoned' => true]);
    }
}
