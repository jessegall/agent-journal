<?php

declare(strict_types=1);

namespace Domain\Plans\Mcp\Tools;

use App\Mcp\CommandTool;
use Domain\Plans\Commands\CreatePlan\CreatePlanCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

#[Description('Creates a draft plan with the next plan number.')]
final class CreatePlanTool extends CommandTool
{
    protected string $name = 'plans_create';

    protected string $command = CreatePlanCommand::class;

    /**
     * The input the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'title' => $schema->string()->description('The goal, in one line.')->required(),
            'brief' => $schema->string()->description('What the plan reaches and why.')->required(),
        ];
    }
}
