<?php

declare(strict_types=1);

namespace Domain\Plans\Mcp\Tools;

use App\Mcp\CommandTool;
use Domain\Plans\Commands\DeletePlan\DeletePlanCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

#[Description('plans.mcp.tools.delete.description')]
final class DeletePlanTool extends CommandTool
{
    protected string $name = 'plans_delete';

    protected string $command = DeletePlanCommand::class;

    /**
     * The input the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'plan' => $schema->string()->description(__('plans.mcp.tools.delete.plan.description'))->required(),
        ];
    }
}
