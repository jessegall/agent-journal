<?php

declare(strict_types=1);

namespace Domain\Plans\Mcp\Tools;

use App\Mcp\Attributes\RequiresSkill;
use App\Mcp\CommandTool;
use Domain\Plans\Commands\CreatePlan\CreatePlanCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('plans_create')]
#[RequiresSkill('plans')]
#[Description('plans.mcp.tools.create.description')]
final class CreatePlanTool extends CommandTool
{
    protected string $command = CreatePlanCommand::class;

    /**
     * The input the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'title' => $schema->string()->description(__('plans.mcp.tools.create.title.description'))->required(),
            'brief' => $schema->string()->description(__('plans.mcp.tools.create.brief.description'))->required(),
            'messages' => $schema->array()
                ->items($schema->string())
                ->description(__('plans.mcp.tools.create.messages.description')),
        ];
    }
}
