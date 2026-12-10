<?php

declare(strict_types=1);

namespace Domain\Tasks\Mcp\Tools;

use App\Bus\Attributes\DispatchesCommand;
use App\Mcp\Data\ToolResult;
use App\Mcp\Support\ToolArgumentSet;
use Domain\Tasks\Commands\EditTask\EditTaskCommand;
use Domain\Tasks\Enums\TaskTextLimit;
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
#[Name('tasks_edit')]
#[IsDestructive(false)]
#[DispatchesCommand(EditTaskCommand::class)]
#[Description('Change the title or brief of a task at the revision you read.')]
final class EditTaskTool extends TaskWriteTool
{
    protected function writeSchema(JsonSchema $schema): array
    {
        return [
            TaskReadResult::ID_ARGUMENT => $this->recordIdArgument($schema),
            'expected_revision' => $schema->integer()->min(1)->required(),
            'title' => $schema->string()->max(TaskTextLimit::Title->value),
            'brief' => $schema->string()->max(TaskTextLimit::Note->value),
        ];
    }

    protected function command(ToolArgumentSet $arguments): EditTaskCommand
    {
        $taskId = $arguments->ulid(TaskReadResult::ID_ARGUMENT);
        $expectedRevision = $arguments->positiveInteger('expected_revision');
        $title = $arguments->optionalString('title');
        $brief = $arguments->optionalString('brief');

        return new EditTaskCommand(
            $taskId,
            $expectedRevision,
            $title,
            $brief,
        );
    }

    /**
     * @param  Option<mixed>  $replied
     */
    protected function present(Option $replied): ToolResult
    {
        $revision = $replied->get();

        return ToolResult::succeeded(['revision' => $revision]);
    }
}
