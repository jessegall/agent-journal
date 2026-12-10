<?php

declare(strict_types=1);

namespace Domain\Plans\Mcp\Tools;

use App\Bus\Attributes\DispatchesCommand;
use App\Mcp\Support\ToolArgumentSet;
use Domain\Plans\Commands\UnassignPlanWork\UnassignPlanWorkCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;

/**
 * @deprecated
 */
#[IsIdempotent]
#[IsDestructive]
#[Name('plans_unassign_work')]
#[DispatchesCommand(UnassignPlanWorkCommand::class)]
#[Description('Release a plan or phase and its unfinished work using the root assignment reference you read.')]
final class UnassignPlanWorkTool extends PlanCascadeTool
{
    protected function writeSchema(JsonSchema $schema): array
    {
        return [
            'root' => $this->rootSchema($schema),
            'expected_assignment' => $this->expectedSchema($schema),
        ];
    }

    protected function command(ToolArgumentSet $arguments): UnassignPlanWorkCommand
    {
        return new UnassignPlanWorkCommand($this->root($arguments), $this->expected($arguments));
    }
}
