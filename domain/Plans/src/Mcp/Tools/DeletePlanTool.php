<?php

declare(strict_types=1);

namespace Domain\Plans\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Mcp\Attributes\RequiresSkill;
use App\Mcp\CommandTool;
use Domain\Plans\Commands\DeletePlan\DeletePlanCommand;
use Domain\Plans\Models\Plan;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('plans_delete')]
#[RequiresSkill('plans')]
#[Policy(Plan::class, Authorize::Delete)]
#[Description('plans.mcp.tools.delete.description')]
final class DeletePlanTool extends CommandTool
{
    protected string $command = DeletePlanCommand::class;

    /**
     * The input the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return ['plan' => $schema->string()->description(__('plans.mcp.tools.delete.plan.description'))->required()];
    }
}
