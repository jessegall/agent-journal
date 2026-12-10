<?php

declare(strict_types=1);

namespace Domain\Plans\Mcp\Tools;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;
use App\Mcp\CommandTool;
use Domain\Plans\Commands\CreatePlan\CreatePlanCommand;
use Domain\Plans\Data\CreatePlanData;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Creates a draft plan with the next plan number.')]
final class CreatePlanTool extends CommandTool
{
    protected string $name = 'plans_create';

    /**
     * The input the tool takes.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'title' => $schema->string()->description('The goal, in one line.')->required(),
            'brief' => $schema->string()->description('What the plan reaches and why.')->required(),
        ];
    }

    /**
     * The command the request asks for: creates the plan.
     */
    protected function commandFor(Request $request, Actor $actor): Command
    {
        $title = $request->string('title')->toString();
        $brief = $request->string('brief')->toString();
        $data = CreatePlanData::validateAndCreate(['title' => $title, 'brief' => $brief]);

        return new CreatePlanCommand($actor->getKey(), $data);
    }
}
