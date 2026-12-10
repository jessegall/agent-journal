<?php

declare(strict_types=1);

namespace Domain\Tasks\Mcp\Tools;

use App\Bus\Attributes\DispatchesCommand;
use App\Mcp\Data\ToolResult;
use App\Mcp\Support\ToolArgumentSet;
use Domain\Tasks\Commands\BlockTask\BlockTaskCommand;
use Domain\Tasks\Enums\TaskStatus;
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
#[Name('tasks_block')]
#[IsDestructive(false)]
#[DispatchesCommand(BlockTaskCommand::class)]
#[Description('Block your current task run with the reason it must wait.')]
final class BlockTaskTool extends TaskWriteTool
{
    protected function writeSchema(JsonSchema $schema): array
    {
        return [
            ...$this->runSchema($schema),
            'reason' => $schema->string()->max(TaskTextLimit::Note->value)->required(),
        ];
    }

    protected function command(ToolArgumentSet $arguments): BlockTaskCommand
    {
        $taskId = $arguments->ulid(TaskReadResult::ID_ARGUMENT);
        $runNumber = $arguments->positiveInteger('run_number');
        $reason = $arguments->text('reason');

        return new BlockTaskCommand(
            $taskId,
            $runNumber,
            $reason,
        );
    }

    /**
     * @param  Option<mixed>  $replied
     */
    protected function present(Option $replied): ToolResult
    {
        return ToolResult::succeeded(['state' => TaskStatus::Blocked->value]);
    }
}
