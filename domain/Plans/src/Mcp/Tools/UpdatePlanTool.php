<?php

declare(strict_types=1);

namespace Domain\Plans\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Mcp\Attributes\RequiresSkill;
use App\Mcp\CommandTool;
use Domain\Plans\Commands\UpdatePlan\UpdatePlanCommand;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Models\Plan;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('plans_update')]
#[RequiresSkill('plans')]
#[Policy(Plan::class, Authorize::Update)]
#[Description('plans.mcp.tools.update.description')]
final class UpdatePlanTool extends CommandTool
{
    protected string $command = UpdatePlanCommand::class;

    /**
     * The input the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'plan' => $schema->string()->description(__('plans.mcp.tools.update.plan.description'))->required(),
            'title' => $schema->string()->description(__('plans.mcp.tools.update.title.description')),
            'brief' => $schema->string()->description(__('plans.mcp.tools.update.brief.description')),
            'status' => $schema->string()
                ->enum(PlanStatus::class)
                ->description(__('plans.mcp.tools.update.status.description')),
        ];
    }
}
