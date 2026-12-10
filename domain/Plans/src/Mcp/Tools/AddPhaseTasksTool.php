<?php

declare(strict_types=1);

namespace Domain\Plans\Mcp\Tools;

use App\Bus\Attributes\DispatchesCommand;
use App\Mcp\Data\ToolResult;
use App\Mcp\Support\ToolArgumentSet;
use Domain\Plans\Commands\AddPhaseTasks\AddPhaseTasksCommand;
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
#[Name('phases_add_tasks')]
#[DispatchesCommand(AddPhaseTasksCommand::class)]
#[Description('Append tasks in order to a phase at the revision you read.')]
final class AddPhaseTasksTool extends PlanWriteTool
{
    protected function writeSchema(JsonSchema $schema): array
    {
        return [
            'phase_id' => $this->recordIdArgument($schema),
            'task_ids' => $schema->array()
                ->items($this->optionalRecordIdArgument($schema))
                ->min(1)
                ->max(AddPhaseTasksCommand::MAX_TASKS)
                ->required(),
            'expected_revision' => $schema->integer()->min(1)->required(),
        ];
    }

    protected function command(ToolArgumentSet $arguments): AddPhaseTasksCommand
    {
        $phaseId = $arguments->ulid('phase_id');
        $expectedRevision = $arguments->positiveInteger('expected_revision');
        $taskIds = $arguments->ulids('task_ids');

        return new AddPhaseTasksCommand(
            $phaseId,
            expectedRevision: $expectedRevision,
            taskIds: $taskIds,
        );
    }

    /**
     * @param  Option<mixed>  $replied
     */
    protected function present(Option $replied): ToolResult
    {
        return ToolResult::succeeded([]);
    }
}
