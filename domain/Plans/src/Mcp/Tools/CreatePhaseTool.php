<?php

declare(strict_types=1);

namespace Domain\Plans\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Mcp\Attributes\RequiresSkill;
use App\Mcp\CommandTool;
use Domain\Plans\Commands\CreatePhase\CreatePhaseCommand;
use Domain\Plans\Models\Plan;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('phases_create')]
#[RequiresSkill('plans')]
#[Policy(Plan::class, Authorize::Update)]
#[Description('plans.mcp.tools.create_phase.description')]
final class CreatePhaseTool extends CommandTool
{
    protected string $command = CreatePhaseCommand::class;

    /**
     * The input the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'plan' => $schema->string()->description(__('plans.mcp.tools.create_phase.plan.description'))->required(),
            'title' => $schema->string()->description(__('plans.mcp.tools.create_phase.title.description'))->required(),
            'goal' => $schema->string()->description(__('plans.mcp.tools.create_phase.goal.description'))->required(),
        ];
    }
}
