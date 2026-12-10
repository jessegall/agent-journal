<?php

declare(strict_types=1);

namespace Domain\Plans\Mcp\Tools;

use App\Bus\Attributes\DispatchesCommand;
use App\Mcp\Data\ToolResult;
use App\Mcp\Support\ToolArgumentSet;
use Domain\Plans\Commands\FinishPlan\FinishPlanCommand;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Enums\PlanTextLimit;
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
#[Name('plans_finish')]
#[DispatchesCommand(FinishPlanCommand::class)]
#[Description('Finish a started plan when all its tasks have ended.')]
final class FinishPlanTool extends PlanWriteTool
{
    protected function writeSchema(JsonSchema $schema): array
    {
        return [
            ...$this->planRevisionSchema($schema),
            'note' => $schema->string()->max(PlanTextLimit::Note->value)->required(),
        ];
    }

    protected function command(ToolArgumentSet $arguments): FinishPlanCommand
    {
        $planId = $arguments->ulid('plan_id');
        $expectedRevision = $arguments->positiveInteger('expected_revision');
        $note = $arguments->text('note');

        return new FinishPlanCommand(
            $planId,
            $expectedRevision,
            $note,
        );
    }

    /**
     * @param  Option<mixed>  $replied
     */
    protected function present(Option $replied): ToolResult
    {
        return ToolResult::succeeded(['state' => PlanStatus::Done->value]);
    }
}
