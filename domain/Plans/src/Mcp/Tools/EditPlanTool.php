<?php

declare(strict_types=1);

namespace Domain\Plans\Mcp\Tools;

use App\Bus\Attributes\DispatchesCommand;
use App\Mcp\Data\ToolResult;
use App\Mcp\Support\ToolArgumentSet;
use Domain\Plans\Commands\EditPlan\EditPlanCommand;
use Domain\Plans\Enums\PlanTextLimit;
use Domain\Plans\Enums\PlanType;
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
#[Name('plans_edit')]
#[IsDestructive(false)]
#[DispatchesCommand(EditPlanCommand::class)]
#[Description('Change a plan at the revision you read.')]
final class EditPlanTool extends PlanWriteTool
{
    protected function writeSchema(JsonSchema $schema): array
    {
        return [
            ...$this->planRevisionSchema($schema),
            'title' => $schema->string()->max(PlanTextLimit::Title->value),
            'brief' => $schema->string()->max(PlanTextLimit::Brief->value),
            'type' => $this->typeSchema($schema),
        ];
    }

    protected function command(ToolArgumentSet $arguments): EditPlanCommand
    {
        $planId = $arguments->ulid('plan_id');
        $expectedRevision = $arguments->positiveInteger('expected_revision');
        $title = $arguments->optionalString('title');
        $brief = $arguments->optionalString('brief');
        $type = $arguments->optionalEnum('type', PlanType::class);

        return new EditPlanCommand(
            $planId,
            $expectedRevision,
            $title,
            $brief,
            $type,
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
