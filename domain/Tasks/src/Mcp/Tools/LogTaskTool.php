<?php

declare(strict_types=1);

namespace Domain\Tasks\Mcp\Tools;

use App\Bus\Attributes\DispatchesCommand;
use App\Mcp\Data\ToolResult;
use App\Mcp\Support\ToolArgumentSet;
use Domain\Tasks\Commands\LogTaskRun\LogTaskRunCommand;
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
#[Name('tasks_log')]
#[IsDestructive(false)]
#[DispatchesCommand(LogTaskRunCommand::class)]
#[Description('Add a line to the log of your current task run.')]
final class LogTaskTool extends TaskWriteTool
{
    protected function writeSchema(JsonSchema $schema): array
    {
        return [
            ...$this->runSchema($schema),
            'text' => $schema->string()->max(TaskTextLimit::Note->value)->required(),
        ];
    }

    protected function command(ToolArgumentSet $arguments): LogTaskRunCommand
    {
        $taskId = $arguments->ulid(TaskReadResult::ID_ARGUMENT);
        $runNumber = $arguments->positiveInteger('run_number');
        $text = $arguments->text('text');

        return new LogTaskRunCommand(
            $taskId,
            $runNumber,
            $text,
        );
    }

    /**
     * @param  Option<mixed>  $replied
     */
    protected function present(Option $replied): ToolResult
    {
        $commandResult = $replied->get();

        return ToolResult::succeeded(['entry_id' => $commandResult]);
    }
}
