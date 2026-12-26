<?php

declare(strict_types=1);

namespace Domain\Plans\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Mcp\Attributes\RequiresSkill;
use App\Mcp\CommandTool;
use Domain\Plans\Commands\RemovePlanTask\RemovePlanTaskCommand;
use Domain\Plans\Models\Plan;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[RequiresSkill('plans')]
#[Name('plans_remove_task')]
#[Policy(Plan::class, Authorize::Update)]
#[Description('plans.mcp.tools.remove_task.description')]
final class RemovePlanTaskTool extends CommandTool
{
    protected string $command = RemovePlanTaskCommand::class;

    /**
     * The input the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'plan' => $schema->string()->description(__('plans.mcp.tools.remove_task.plan.description'))->required(),
            'task' => $schema->string()->description(__('plans.mcp.tools.remove_task.task.description'))->required(),
        ];
    }
}
