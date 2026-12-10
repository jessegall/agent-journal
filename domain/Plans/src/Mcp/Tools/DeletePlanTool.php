<?php

declare(strict_types=1);

namespace Domain\Plans\Mcp\Tools;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;
use App\Mcp\CommandTool;
use Domain\Plans\Commands\DeletePlan\DeletePlanCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Deletes a plan with its phases.')]
final class DeletePlanTool extends CommandTool
{
    protected string $name = 'plans_delete';

    /**
     * The input the tool takes.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'plan' => $schema->string()->description('The id of the plan.')->required(),
        ];
    }

    /**
     * The command the request asks for: deletes the plan.
     */
    protected function commandFor(Request $request, Actor $actor): Command
    {
        return new DeletePlanCommand($actor->getKey(), $request->string('plan')->toString());
    }
}
