<?php

declare(strict_types=1);

namespace Domain\Tasks\Mcp\Tools;

use App\Bus\Attributes\DispatchesCommand;
use App\Mcp\Data\ToolResult;
use App\Mcp\Support\ToolArgumentSet;
use Domain\Tasks\Commands\FocusTask\FocusTaskCommand;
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
#[Name('tasks_focus')]
#[IsDestructive(false)]
#[DispatchesCommand(FocusTaskCommand::class)]
#[Description('Put one of your started tasks in focus: its work comes back on top and is the work in hand again.')]
final class FocusTaskTool extends TaskWriteTool
{
    protected function writeSchema(JsonSchema $schema): array
    {
        return [TaskReadResult::ID_ARGUMENT => $this->recordIdArgument($schema)];
    }

    protected function command(ToolArgumentSet $arguments): FocusTaskCommand
    {
        return new FocusTaskCommand($arguments->ulid(TaskReadResult::ID_ARGUMENT));
    }

    /**
     * @param  Option<mixed>  $replied
     */
    protected function present(Option $replied): ToolResult
    {
        return ToolResult::succeeded(['focused' => true]);
    }
}
