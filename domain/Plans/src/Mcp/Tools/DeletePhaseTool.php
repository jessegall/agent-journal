<?php

declare(strict_types=1);

namespace Domain\Plans\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Mcp\Attributes\RequiresSkill;
use App\Mcp\CommandTool;
use Domain\Plans\Commands\DeletePhase\DeletePhaseCommand;
use Domain\Plans\Models\Plan;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('phases_delete')]
#[RequiresSkill('plans')]
#[Policy(Plan::class, Authorize::Update)]
#[Description('plans.mcp.tools.delete_phase.description')]
final class DeletePhaseTool extends CommandTool
{
    protected string $command = DeletePhaseCommand::class;

    /**
     * The input the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'plan' => $schema->string()->description(__('plans.mcp.tools.delete_phase.plan.description'))->required(),
            'phase' => $schema->string()->description(__('plans.mcp.tools.delete_phase.phase.description'))->required(),
        ];
    }
}
