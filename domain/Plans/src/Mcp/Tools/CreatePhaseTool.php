<?php

declare(strict_types=1);

namespace Domain\Plans\Mcp\Tools;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;
use App\Mcp\CommandTool;
use Domain\Plans\Commands\CreatePhase\CreatePhaseCommand;
use Domain\Plans\Data\CreatePhaseData;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Creates a phase at a plan\'s end.')]
final class CreatePhaseTool extends CommandTool
{
    protected string $name = 'phases_create';

    /**
     * The input the tool takes.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'plan' => $schema->string()->description('The id of the plan.')->required(),
            'title' => $schema->string()->description('What the phase does, in one line.')->required(),
            'goal' => $schema->string()->description('What is true when the phase is done.')->required(),
        ];
    }

    /**
     * The command the request asks for: creates the phase in the plan.
     */
    protected function commandFor(Request $request, Actor $actor): Command
    {
        $title = $request->string('title')->toString();
        $goal = $request->string('goal')->toString();
        $data = CreatePhaseData::validateAndCreate(['title' => $title, 'goal' => $goal]);

        return new CreatePhaseCommand($actor->getKey(), $request->string('plan')->toString(), $data);
    }
}
