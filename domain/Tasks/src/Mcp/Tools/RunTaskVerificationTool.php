<?php

declare(strict_types=1);

namespace Domain\Tasks\Mcp\Tools;

use App\Bus\Attributes\DispatchesCommand;
use App\Mcp\Data\ToolResult;
use App\Mcp\Support\ToolArgumentSet;
use Domain\Tasks\Commands\RunTaskVerification\RunTaskVerificationCommand;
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
#[IsDestructive(false)]
#[Name('tasks_run_verification')]
#[DispatchesCommand(RunTaskVerificationCommand::class)]
#[Description('Record that a process run you opened checks your current task run; its result becomes the proof.')]
final class RunTaskVerificationTool extends TaskWriteTool
{
    protected function writeSchema(JsonSchema $schema): array
    {
        return [
            ...$this->runSchema($schema),
            'process_run_id' => $schema->string()->required(),
            'operation' => $schema->string()->max(200)->required(),
        ];
    }

    protected function command(ToolArgumentSet $arguments): RunTaskVerificationCommand
    {
        $taskId = $arguments->ulid(TaskReadResult::ID_ARGUMENT);
        $runNumber = $arguments->positiveInteger('run_number');
        $processRunId = $arguments->ulid('process_run_id');
        $operation = $arguments->text('operation');

        return new RunTaskVerificationCommand(
            $taskId,
            runNumber: $runNumber,
            processRunId: $processRunId,
            operation: $operation,
        );
    }

    /**
     * @param  Option<mixed>  $replied
     */
    protected function present(Option $replied): ToolResult
    {
        $commandResult = $replied->get();

        return ToolResult::succeeded(['verification_id' => $commandResult]);
    }
}
