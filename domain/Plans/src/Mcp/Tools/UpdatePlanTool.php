<?php

declare(strict_types=1);

namespace Domain\Plans\Mcp\Tools;

use App\Mcp\CommandTool;
use Domain\Plans\Commands\UpdatePlan\UpdatePlanCommand;
use Domain\Plans\Enums\PlanStatus;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

#[Description('Changes a plan\'s title, brief or status; what is left out stays.')]
final class UpdatePlanTool extends CommandTool
{
    protected string $name = 'plans_update';

    protected string $command = UpdatePlanCommand::class;

    /**
     * The input the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'plan' => $schema->string()->description('The id of the plan.')->required(),
            'title' => $schema->string()->description('The new title.'),
            'brief' => $schema->string()->description('The new brief.'),
            'status' => $schema->string()->enum(PlanStatus::class)->description('The new status.'),
        ];
    }
}
